<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$id = (int) query_param('id');
$editing = $id > 0;
$achievement = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM prestasi WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $studentId]);
    $achievement = $stmt->fetch();
    if (!$achievement) {
        flash('danger', __('prestasi.not_found'));
        redirect('mahasiswa/prestasi.php');
    }
}

$pageTitle = $editing ? __('prestasi.edit') : __('prestasi.add');
$pageDescription = $editing ? __('prestasi.edit_subtitle') : __('prestasi.create_subtitle');
$activeMenu = 'prestasi';

$proof = $achievement['dokumen_bukti'] ?? null;
$photo = $achievement['foto_dokumentasi'] ?? null;

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('nav.achievements')) ?></div>
        <h1><?= e($editing ? __('prestasi.edit_title') : __('prestasi.create_title')) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/prestasi.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?></a>
    </div>
</div>

<?php if ($editing && $achievement['status'] !== 'Menunggu Verifikasi'): ?>
    <div class="alert alert-warning d-flex align-items-start gap-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span><?= e(__('prestasi.status_reset_info')) ?></span>
            <?= status_badge((string) $achievement['status']) ?>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('actions/prestasi_save.php')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $editing ? $id : 0 ?>">
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="surface-card form-card mb-3">
                <div class="form-section-title"><?= e(__('prestasi.detail_title')) ?></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="nama_kegiatan"><?= e(__('prestasi.name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('nama_kegiatan') ? 'is-invalid' : '' ?>" id="nama_kegiatan" name="nama_kegiatan" value="<?= e(old('nama_kegiatan', $achievement['nama_kegiatan'] ?? '')) ?>" maxlength="200" placeholder="<?= e(__('prestasi.name_placeholder')) ?>" required>
                        <?php if (field_error('nama_kegiatan')): ?><div class="invalid-feedback"><?= e(field_error('nama_kegiatan')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="kategori"><?= e(__('prestasi.category')) ?> <span class="text-danger">*</span></label>
                        <select class="form-select <?= field_error('kategori') ? 'is-invalid' : '' ?>" id="kategori" name="kategori" required>
                            <?php foreach (KATEGORI_PRESTASI as $item): ?>
                                <option value="<?= e($item) ?>" <?= old('kategori', $achievement['kategori'] ?? 'Kompetisi') === $item ? 'selected' : '' ?>><?= e(category_label($item)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (field_error('kategori')): ?><div class="invalid-feedback"><?= e(field_error('kategori')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tingkat"><?= e(__('prestasi.level')) ?> <span class="text-danger">*</span></label>
                        <select class="form-select <?= field_error('tingkat') ? 'is-invalid' : '' ?>" id="tingkat" name="tingkat" required>
                            <?php foreach (TINGKAT_PRESTASI as $item): ?>
                                <option value="<?= e($item) ?>" <?= old('tingkat', $achievement['tingkat'] ?? 'Nasional') === $item ? 'selected' : '' ?>><?= e(level_label($item)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (field_error('tingkat')): ?><div class="invalid-feedback"><?= e(field_error('tingkat')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="penyelenggara"><?= e(__('prestasi.organizer')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('penyelenggara') ? 'is-invalid' : '' ?>" id="penyelenggara" name="penyelenggara" value="<?= e(old('penyelenggara', $achievement['penyelenggara'] ?? '')) ?>" maxlength="200" placeholder="<?= e(__('prestasi.organizer_placeholder')) ?>" required>
                        <?php if (field_error('penyelenggara')): ?><div class="invalid-feedback"><?= e(field_error('penyelenggara')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="tanggal"><?= e(__('prestasi.date')) ?> <span class="text-danger">*</span></label>
                        <input type="date" class="form-control <?= field_error('tanggal') ? 'is-invalid' : '' ?>" id="tanggal" name="tanggal" value="<?= e(old('tanggal', date_input($achievement['tanggal'] ?? ''))) ?>" max="<?= date('Y-m-d') ?>" required>
                        <?php if (field_error('tanggal')): ?><div class="invalid-feedback"><?= e(field_error('tanggal')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="peringkat"><?= e(__('prestasi.rank')) ?></label>
                        <input type="text" class="form-control <?= field_error('peringkat') ? 'is-invalid' : '' ?>" id="peringkat" name="peringkat" value="<?= e(old('peringkat', $achievement['peringkat'] ?? '')) ?>" maxlength="100" placeholder="<?= e(__('prestasi.rank_placeholder')) ?>">
                        <?php if (field_error('peringkat')): ?><div class="invalid-feedback"><?= e(field_error('peringkat')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="deskripsi"><?= e(__('prestasi.description')) ?></label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" placeholder="<?= e(__('prestasi.description_placeholder')) ?>"><?= e(old('deskripsi', $achievement['deskripsi'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="surface-card form-card">
                <div class="form-section-title"><?= e(__('common.file')) ?></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="dokumen_bukti"><?= e(__('prestasi.proof')) ?> <span class="text-danger">*</span></label>
                        <?php if ($proof && upload_exists($proof)): ?>
                            <div class="current-file">
                                <i class="bi bi-file-earmark-text"></i>
                                <a href="<?= e(upload_url($proof)) ?>" target="_blank" rel="noopener" class="text-truncate flex-grow-1"><?= e(basename($proof)) ?></a>
                                <span class="badge badge-soft-success"><?= e(__('common.current_file')) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="upload-box">
                            <input type="file" class="form-control js-file-input <?= field_error('dokumen_bukti') ? 'is-invalid' : '' ?>" id="dokumen_bukti" name="dokumen_bukti" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-file-label="#proofFileName" <?= !$editing ? 'required' : '' ?>>
                            <div class="form-text mt-2" id="proofFileName"><?= e(__('prestasi.proof_hint')) ?></div>
                            <?php if (field_error('dokumen_bukti')): ?><div class="invalid-feedback d-block"><?= e(field_error('dokumen_bukti')) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="foto_dokumentasi"><?= e(__('prestasi.photo')) ?></label>
                        <?php if ($photo && upload_exists($photo)): ?>
                            <div class="current-file">
                                <i class="bi bi-image"></i>
                                <a href="<?= e(upload_url($photo)) ?>" target="_blank" rel="noopener" class="text-truncate flex-grow-1"><?= e(basename($photo)) ?></a>
                                <span class="badge badge-soft-success"><?= e(__('common.current_file')) ?></span>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                <label class="form-check-label small text-danger" for="remove_photo"><?= e(__('common.remove')) ?></label>
                            </div>
                        <?php endif; ?>
                        <div class="upload-box">
                            <input type="file" class="form-control js-file-input <?= field_error('foto_dokumentasi') ? 'is-invalid' : '' ?>" id="foto_dokumentasi" name="foto_dokumentasi" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="#photoFileName">
                            <div class="form-text mt-2" id="photoFileName"><?= e(__('prestasi.photo_hint')) ?></div>
                            <?php if (field_error('foto_dokumentasi')): ?><div class="invalid-feedback d-block"><?= e(field_error('foto_dokumentasi')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?= e(url('mahasiswa/prestasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.cancel')) ?></a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e($editing ? __('common.save_changes') : __('common.save')) ?></button>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="surface-card mb-3">
                <div class="surface-head">
                    <h2><?= e(__('common.info')) ?></h2>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-start gap-2 mb-3">
                        <span class="stat-icon stat-blue mb-0"><i class="bi bi-patch-check-fill"></i></span>
                        <div class="small text-secondary"><?= e(__('prestasi.only_verified_public')) ?></div>
                    </div>
                    <div class="d-flex align-items-start gap-2 mb-3">
                        <span class="stat-icon stat-amber mb-0"><i class="bi bi-hourglass-split"></i></span>
                        <div class="small text-secondary"><?= e(__('prestasi.status_reset_info')) ?></div>
                    </div>
                    <div class="d-flex align-items-start gap-2">
                        <span class="stat-icon stat-teal mb-0"><i class="bi bi-image"></i></span>
                        <div class="small text-secondary"><?= e(__('prestasi.photo_hint')) ?></div>
                    </div>
                </div>
            </div>

            <?php if ($editing && !empty($achievement['catatan_admin'])): ?>
                <div class="surface-card">
                    <div class="surface-head"><h2><?= e(__('prestasi.admin_note')) ?></h2></div>
                    <div class="card-body">
                        <div class="note-box <?= $achievement['status'] === 'Ditolak' ? 'is-danger' : 'is-success' ?>"><?= nl2br(e($achievement['catatan_admin'])) ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
