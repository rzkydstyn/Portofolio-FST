<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_mahasiswa();

$studentId = (int) auth_id();
$id = (int) query_param('id');
$editing = $id > 0;
$organization = null;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM organisasi WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $studentId]);
    $organization = $stmt->fetch();
    if (!$organization) {
        flash('danger', __('organisasi.not_found'));
        redirect('mahasiswa/organisasi.php');
    }
}

$pageTitle = $editing ? __('organisasi.edit') : __('organisasi.add');
$activeMenu = 'organisasi';

include __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div>
        <div class="page-eyebrow"><?= e(__('nav.organizations')) ?></div>
        <h1><?= e($editing ? __('organisasi.edit_title') : __('organisasi.create_title')) ?></h1>
        <p><?= e(__('organisasi.subtitle')) ?></p>
    </div>
    <div class="page-heading-actions">
        <a href="<?= e(url('mahasiswa/organisasi.php')) ?>" class="btn btn-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i><?= e(__('common.back')) ?></a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <form method="post" action="<?= e(url('actions/organisasi_save.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $editing ? $id : 0 ?>">
            <div class="surface-card form-card">
                <div class="form-section-title"><?= e(__('organisasi.title')) ?></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="nama_organisasi"><?= e(__('organisasi.name')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('nama_organisasi') ? 'is-invalid' : '' ?>" id="nama_organisasi" name="nama_organisasi" value="<?= e(old('nama_organisasi', $organization['nama_organisasi'] ?? '')) ?>" maxlength="200" placeholder="<?= e(__('organisasi.name_placeholder')) ?>" required>
                        <?php if (field_error('nama_organisasi')): ?><div class="invalid-feedback"><?= e(field_error('nama_organisasi')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="jabatan"><?= e(__('organisasi.position')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('jabatan') ? 'is-invalid' : '' ?>" id="jabatan" name="jabatan" value="<?= e(old('jabatan', $organization['jabatan'] ?? '')) ?>" maxlength="100" placeholder="<?= e(__('organisasi.position_placeholder')) ?>" required>
                        <?php if (field_error('jabatan')): ?><div class="invalid-feedback"><?= e(field_error('jabatan')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="periode"><?= e(__('organisasi.period')) ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= field_error('periode') ? 'is-invalid' : '' ?>" id="periode" name="periode" value="<?= e(old('periode', $organization['periode'] ?? '')) ?>" maxlength="50" placeholder="<?= e(__('organisasi.period_placeholder')) ?>" required>
                        <?php if (field_error('periode')): ?><div class="invalid-feedback"><?= e(field_error('periode')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="deskripsi"><?= e(__('organisasi.description')) ?></label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="6" placeholder="<?= e(__('organisasi.description_placeholder')) ?>"><?= e(old('deskripsi', $organization['deskripsi'] ?? '')) ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="<?= e(url('mahasiswa/organisasi.php')) ?>" class="btn btn-ghost"><?= e(__('common.cancel')) ?></a>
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
                    <span class="stat-icon stat-teal mb-0"><i class="bi bi-people-fill"></i></span>
                    <div class="small text-secondary"><?= e(__('organisasi.subtitle')) ?></div>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <span class="stat-icon stat-blue mb-0"><i class="bi bi-globe2"></i></span>
                    <div class="small text-secondary"><?= e(__('directory.subtitle')) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
