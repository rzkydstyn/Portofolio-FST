<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$id = (int) query_param('id');
$editing = $id > 0;
$training = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM pelatihan WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $studentId]);
    $training = $stmt->fetch();
    if (!$training) {
        flash('danger', __('pelatihan.not_found'));
        redirect('mahasiswa/pelatihan.php');
    }
}

$certificate = $training['sertifikat'] ?? null;
$pageTitle = $editing ? __('pelatihan.edit') : __('pelatihan.add');
$activeMenu = 'pelatihan';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('nav.trainings')) ?></div>
        <h1><?= e($editing ? __('pelatihan.edit_title') : __('pelatihan.create_title')) ?></h1>
        <p><?= e(__('pelatihan.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/pelatihan.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?></a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <form method="post" action="<?= e(url('actions/pelatihan_save.php')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $editing ? $id : 0 ?>">
            <div class="surface-card form-card">
                <div class="form-section-title"><?= e(__('pelatihan.title')) ?></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="nama_kegiatan"><?= e(__('pelatihan.name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('nama_kegiatan') ? 'is-invalid' : '' ?>" id="nama_kegiatan" name="nama_kegiatan" value="<?= e(old('nama_kegiatan', $training['nama_kegiatan'] ?? '')) ?>" maxlength="200" placeholder="<?= e(__('pelatihan.name_placeholder')) ?>" required>
                        <?php if (field_error('nama_kegiatan')): ?><div class="invalid-feedback"><?= e(field_error('nama_kegiatan')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="penyelenggara"><?= e(__('pelatihan.organizer')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('penyelenggara') ? 'is-invalid' : '' ?>" id="penyelenggara" name="penyelenggara" value="<?= e(old('penyelenggara', $training['penyelenggara'] ?? '')) ?>" maxlength="200" required>
                        <?php if (field_error('penyelenggara')): ?><div class="invalid-feedback"><?= e(field_error('penyelenggara')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="tanggal"><?= e(__('pelatihan.date')) ?> <span class="text-danger">*</span></label>
                        <input type="date" class="form-control <?= field_error('tanggal') ? 'is-invalid' : '' ?>" id="tanggal" name="tanggal" value="<?= e(old('tanggal', date_input($training['tanggal'] ?? ''))) ?>" required>
                        <?php if (field_error('tanggal')): ?><div class="invalid-feedback"><?= e(field_error('tanggal')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="deskripsi"><?= e(__('pelatihan.description')) ?></label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" placeholder="<?= e(__('pelatihan.description_placeholder')) ?>"><?= e(old('deskripsi', $training['deskripsi'] ?? '')) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="sertifikat"><?= e(__('pelatihan.certificate')) ?></label>
                        <?php if ($certificate && upload_exists($certificate)): ?>
                            <div class="current-file">
                                <i class="bi bi-file-earmark-check"></i>
                                <a href="<?= e(upload_url($certificate)) ?>" target="_blank" rel="noopener" class="text-truncate flex-grow-1"><?= e(basename($certificate)) ?></a>
                                <span class="badge badge-soft-success"><?= e(__('common.current_file')) ?></span>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="remove_certificate" id="remove_certificate" value="1">
                                <label class="form-check-label small text-danger" for="remove_certificate"><?= e(__('common.remove')) ?></label>
                            </div>
                        <?php endif; ?>
                        <div class="upload-box">
                            <input type="file" class="form-control js-file-input <?= field_error('sertifikat') ? 'is-invalid' : '' ?>" id="sertifikat" name="sertifikat" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-file-label="#certificateFileName">
                            <div class="form-text mt-2" id="certificateFileName"><?= e(__('pelatihan.certificate_hint')) ?></div>
                            <?php if (field_error('sertifikat')): ?><div class="invalid-feedback d-block"><?= e(field_error('sertifikat')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="<?= e(url('mahasiswa/pelatihan.php')) ?>" class="btn btn-ghost"><?= e(__('common.cancel')) ?></a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e($editing ? __('common.save_changes') : __('common.save')) ?></button>
                </div>
            </div>
        </form>
    </div>
    <div class="col-xl-4">
        <div class="surface-card">
            <div class="surface-head"><h2><?= e(__('common.info')) ?></h2></div>
            <div class="card-body">
                <div class="d-flex align-items-start gap-2 mb-3">
                    <span class="stat-icon stat-teal mb-0"><i class="bi bi-easel2-fill"></i></span>
                    <div class="small text-secondary"><?= e(__('pelatihan.subtitle')) ?></div>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <span class="stat-icon stat-blue mb-0"><i class="bi bi-file-earmark-check"></i></span>
                    <div class="small text-secondary"><?= e(__('pelatihan.certificate_hint')) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
