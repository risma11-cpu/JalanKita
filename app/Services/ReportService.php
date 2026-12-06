<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ReportService
{
    /** Disk privat: storage/app/private. Tidak bisa dibuka langsung lewat URL publik. */
    private const DISK = 'local';

    /** @param array<int, UploadedFile> $photos */
    public function create(User $user, array $data, array $photos): Report
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($user, $data, $photos, &$stored) {
                $report = new Report($data);
                $report->user_id = $user->id;
                $report->status = ReportStatus::Menunggu;
                $report->save();

                foreach ($photos as $photo) {
                    $report->photos()->create($this->store($photo, "laporan/{$report->id}", $stored));
                }

                $report->histories()->create([
                    'changed_by' => $user->id,
                    'old_status' => null,
                    'new_status' => ReportStatus::Menunggu,
                    'notes' => 'Laporan dikirim dan menunggu pemeriksaan admin.',
                ]);

                return $report;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);
            throw $e;
        }
    }

    /**
     * @param array<int, UploadedFile> $newPhotos
     * @param array<int, int|string> $removeIds
     */
    public function update(Report $report, array $data, array $newPhotos, array $removeIds): void
    {
        $stored = [];

        try {
            $removedPaths = DB::transaction(function () use ($report, $data, $newPhotos, $removeIds, &$stored) {
                $locked = $this->lockPending($report);

                // Hanya foto milik laporan ini yang boleh dihapus.
                $removed = $locked->photos()->whereKey($removeIds)->get();
                $total = $locked->photos()->count() - $removed->count() + count($newPhotos);
                $max = config('jalankita.photo.max_count');

                if ($total < 1 || $total > $max) {
                    throw ValidationException::withMessages([
                        'photos' => "Jumlah foto laporan harus 1 sampai {$max}.",
                    ]);
                }

                $locked->fill($data)->save();
                $removed->each->delete();

                foreach ($newPhotos as $photo) {
                    $locked->photos()->create($this->store($photo, "laporan/{$locked->id}", $stored));
                }

                return $removed->pluck('path')->all();
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);
            throw $e;
        }

        Storage::disk(self::DISK)->delete($removedPaths);
    }

    public function delete(Report $report): void
    {
        $paths = DB::transaction(function () use ($report) {
            $locked = $this->lockPending($report);
            $paths = $locked->photos()->pluck('path')->all();
            $locked->delete(); // foto dan riwayat ikut terhapus (cascade)

            return $paths;
        });

        Storage::disk(self::DISK)->delete($paths);
    }

    /** @param array<int, UploadedFile> $photos */
    public function changeStatus(
        Report $report,
        User $admin,
        ReportStatus $expected,
        ReportStatus $target,
        ?string $notes,
        array $photos,
        ?string $caption,
    ): void {
        $stored = [];

        try {
            DB::transaction(function () use ($report, $admin, $expected, $target, $notes, $photos, $caption, &$stored) {
                $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
                $current = $locked->status;

                if ($current !== $expected) {
                    $this->fail('status', 'Status laporan sudah berubah. Muat ulang halaman lalu coba lagi.');
                }

                if ($target === $current) {
                    if ($current !== ReportStatus::Proses) {
                        $this->fail('status', 'Catatan tanpa perubahan status hanya untuk laporan Dalam Proses.');
                    }
                } elseif (! $current->canTransitionTo($target)) {
                    $this->fail('status', "Status {$current->label()} tidak dapat diubah menjadi {$target->label()}.");
                }

                if (($target === ReportStatus::Ditolak || $target === $current) && blank($notes)) {
                    $this->fail('notes', $target === ReportStatus::Ditolak
                        ? 'Alasan penolakan wajib diisi.'
                        : 'Catatan tindak lanjut wajib diisi.');
                }

                if ($photos !== [] && ! in_array($target, [ReportStatus::Proses, ReportStatus::Selesai], true)) {
                    $this->fail('photos', 'Foto tindak lanjut hanya untuk status Dalam Proses atau Selesai.');
                }

                $locked->status = $target;
                $locked->updated_at = now();
                $locked->save();

                $locked->histories()->create([
                    'changed_by' => $admin->id,
                    'old_status' => $current,
                    'new_status' => $target,
                    'notes' => $notes,
                ]);

                foreach ($photos as $photo) {
                    $locked->followUpPhotos()->create($this->store($photo, "tindak-lanjut/{$locked->id}", $stored) + [
                        'uploaded_by' => $admin->id,
                        'caption' => $caption,
                    ]);
                }
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);
            throw $e;
        }
    }

    /** Status diperiksa ulang di server, dengan kunci baris database. */
    private function lockPending(Report $report): Report
    {
        $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

        if ($locked->status !== ReportStatus::Menunggu) {
            $this->fail('status', 'Laporan sudah diproses admin sehingga tidak dapat diubah atau dihapus.');
        }

        return $locked;
    }

    private function store(UploadedFile $file, string $folder, array &$stored): array
    {
        $path = $file->store($folder, self::DISK);

        if ($path === false) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        $stored[] = $path;

        return [
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
        ];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}