<style type="text/css">
    .ctr {
        text-align: center
    }

    .nso {}
</style>
<div class="row">
    <div class="col-md-12">
        <?php echo $this->session->flashdata('k'); ?>
        <div class="panel panel-default">
            <div class="panel-body">
                <a href="<?php echo base_url() . $url; ?>/import/<?php echo (int) $id_kelas; ?>"
                    class="btn btn-danger"><i class="fa fa-download"></i> Download File Excel</a>
                <a href="<?php echo base_url() . $url; ?>/upload/<?php echo (int) $id_kelas; ?>"
                    class="btn btn-success"><i class="fa fa-upload"></i> Upload File Excel</a>
            </div>
        </div>
    </div>
    <div class="col-md-12">
        <div class="card">
            <div class="header">
                <h4 class="title">Final Report Notes</h4>
            </div>

            <div class="content">
                <form method="post" id="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="mode_form" value="<?php echo htmlspecialchars($mode_form, ENT_QUOTES, 'UTF-8'); ?>">

                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th width="5%">No</th>
                                <th width="15%">Nama</th>
                                <th width="60%">Teacher's Note</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $no = 1;
                            if (!empty($siswa_kelas)) {
                                foreach ($siswa_kelas as $sk) {
                                    $safe_note = htmlspecialchars((string) $sk['catatan_final'], ENT_QUOTES, 'UTF-8', false);
                                    echo '<input type="hidden" name="id_siswa_' . $no . '" value="' . (int) $sk['id_siswa'] . '">';
                                    ?>
                                    <tr>
                                        <td><?php echo $no; ?></td>
                                        <td><?php echo htmlspecialchars((string) $sk['nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <textarea rows="3" class="form-control input-sm" id="catatan_final_<?php echo $no; ?>"
                                                name="catatan_final_<?php echo $no; ?>"><?php echo $safe_note; ?></textarea>
                                        </td>
                                    </tr>
                                    <?php
                                    $no++;
                                }
                            } else {
                                echo '<tr><td colspan="3">Belum ada data siswa</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>

                    <input type="hidden" name="jumlah" value="<?php echo $no; ?>">
                    <button type="submit" class="btn btn-success" id="tbsimpan"><i class="fa fa-check"></i> Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).on("ready", function () {
        $("#<?php echo $url; ?>").on("submit", function () {
            if ($("#tbsimpan").prop("disabled")) {
                return false;
            }

            var data = $(this).serialize();

            $.ajax({
                type: "POST",
                dataType: "json",
                data: data,
                url: base_url + "<?php echo $url; ?>/simpan",
                beforeSend: function () {
                    $("#tbsimpan").attr("disabled", true);
                },
                success: function (r) {
                    if (r && r.status == "ok") {
                        noti("success", r.data);
                    } else {
                        noti("danger", (r && r.data) ? r.data : "Gagal menyimpan data. Silakan login ulang dan coba lagi.");
                    }
                },
                error: function (xhr) {
                    var msg = "Gagal menyimpan data ke server (HTTP " + xhr.status + "). Pastikan sesi login masih aktif.";
                    noti("danger", msg);
                },
                complete: function () {
                    $("#tbsimpan").attr("disabled", false);
                }
            });

            return false;
        });
    });
</script>
