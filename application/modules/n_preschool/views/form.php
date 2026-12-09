<div class="row">
    <div class="col-md-12">
        <?php echo $this->session->flashdata('k'); ?>
        <div class="card">
            <div class="header">
                <h4 class="title">Upload Data Nilai <?php echo htmlspecialchars(($bawa['nmmapel'] ?? '') . ' - ' . ($bawa['nmkelas'] ?? '') . ' - ' . ($bawa['nmguru'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h4>
            </div>
            <div class="content">
                <form method="post" id="<?php echo htmlspecialchars($nama_form, ENT_QUOTES, 'UTF-8'); ?>"
                    name="<?php echo htmlspecialchars($nama_form, ENT_QUOTES, 'UTF-8'); ?>"
                    action="<?php echo base_url() . $url; ?>/import_nilai" enctype="multipart/form-data">
                    <input type="hidden" name="id_guru_mapel" value="<?php echo (int) ($bawa['id'] ?? 0); ?>">
                    <input type="hidden" name="id_kelas" value="<?php echo (int) $id_kelas; ?>">
                    <input type="hidden" name="bawa_param" value="<?php echo htmlspecialchars($bawa_param ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="row">
                        <div class="col-md-4">
                            <label>Pilih File</label>
                            <input type="file" class="form-control" name="import_excel" accept=".xlsx,.xls" required="true">
                        </div>
                    </div>

                    <p style="margin-top: 15px;">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <a href="<?php echo base_url() . $url . '/index/' . (int) ($bawa['id'] ?? 0); ?>" class="btn btn-default">Kembali</a>
                    </p>
                    <div class="clearfix"></div>
                </form>
            </div>
        </div>
    </div>
</div>
