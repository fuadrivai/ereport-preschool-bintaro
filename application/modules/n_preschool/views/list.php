<div class="row">
    <div class="col-md-12">
        <?php echo $this->session->flashdata('k'); ?>
        <div class="alert alert-warning" style="color: #000">
            <b>Petunjuk : </b><br>
            <ul>
                <li>Menu ini digunakan untuk menginput nilai pengetahuan pada mata pelajaran <b><i>
                            <?php echo htmlspecialchars($detil_mp['nmmapel'] . ", kelas " . $detil_mp['nmkelas'], ENT_QUOTES, 'UTF-8'); ?>.
                        </i></b> </li>
                <li>Jika kompetensi dasar belum ada, silakan klik tombol <b><i>Tambah Topik</i></b>. Untuk mengubah atau
                    menghapus nama KD, silakan klik tombol "<i class="fa fa-pencil"></i>" atau "<i
                        class="fa fa-remove"></i>". </li>
                <li>Untuk mengisikan nilai pengetahuan pada masing-masing KD, silakan klik nama KD, dan akan muncul
                    daftar siswa serta isian nilai. Nilai dalam <b><i>skala 1-100</i></b>. Jangan lupa klik tombol
                    <b><i>Simpan</i></b> di sebelah bawah.</li>
            </ul>
        </div>
    </div>
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-body">
                <?php $bawa_str = (int) $detil_mp['id_mapel'] . "-" . (int) $detil_mp['id_kelas'] . "-" . (int) $detil_mp['id']; ?>
                <a href="<?php echo base_url(); ?>view_mapel" class="btn btn-info"><i class="fa fa-arrow-left"></i>
                    Kembali</a>
                <a href="<?php echo base_url(); ?>n_preschool/cetak/<?php echo $bawa_str; ?>"
                    class="btn btn-warning" target="_blank"><i class="fa fa-print"></i> Cetak</a>

                <a href="<?php echo base_url(); ?>n_preschool/import/<?php echo $bawa_str; ?>"
                    class="btn btn-danger"><i class="fa fa-download"></i> Download File Excel</a>
                <a href="<?php echo base_url(); ?>n_preschool/upload/<?php echo $bawa_str; ?>"
                    class="btn btn-success"><i class="fa fa-upload"></i> Upload File Excel</a>
            </div>
        </div>
    </div>
    <div class="col-md-12">
        <div class="card">
            <div class="header">
                <h5 class="title">Nilai &raquo;
                    <?php echo htmlspecialchars($detil_mp['nmmapel'] . " - " . $detil_mp['nmkelas'], ENT_QUOTES, 'UTF-8'); ?>
                </h5>
            </div>
            <div class="content">
                <p>
                    <a href="#" onclick="return edit(0);" class="btn btn-info"><i class="fa fa-plus-circle"></i> Tambah
                        Topik</a>
                </p>
                <ul class="list-group" id="list_kd">
                    <div id="list_kd_2" style="margin-bottom: 10px"></div>

                </ul>
            </div>
        </div>
    </div>
    <div class="col-md-12">
        <div class="card">
            <div class="header">
                <h4 class="title">Input Nilai </h4>
            </div>
            <div class="content">
                <form name="f_input_nilai" method="post" action="#" id="f_input_nilai">
                    <input type="hidden" name="id_guru_mapel" id="id_guru_mapel" value="<?php echo (int) $detil_mp['id']; ?>">
                    <input type="hidden" name="id_mapel_kd" id="id_mapel_kd" value="">
                    <input type="hidden" name="jenis" id="jenis" value="">
                    <div id="load_nilai">

                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal" id="modal_data">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span
                        aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Set KD</h4>
            </div>
            <form class="form-horizontal" method="post" id="<?php echo $nama_form; ?>" name="<?php echo $nama_form; ?>"
                onsubmit="return simpan_kd();">
                <input type="hidden" name="_id" id="_id" value="">
                <input type="hidden" name="_mode" id="_mode" value="">
                <input type="hidden" name="id_guru" id="id_guru" value="<?php echo (int) $detil_mp['id_guru']; ?>">
                <input type="hidden" name="id_mapel" id="id_mapel" value="<?php echo (int) $detil_mp['id_mapel']; ?>">
                <input type="hidden" name="tingkat" id="tingkat" value="<?php echo (int) $detil_mp['tingkat']; ?>">
                <input type="hidden" name="jenis" id="kd_jenis" value="P">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nama" class="col-sm-2 control-label">Kode</label>
                        <div class="col-sm-10">
                            <input type="text" name="kode" class="form-control" autofocus="true" id="kode" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="nama" class="col-sm-2 control-label">Nama</label>
                        <div class="col-sm-10">
                            <input type="text" name="nama" class="form-control" id="nama" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="nama" class="col-sm-2 control-label">Mid/Final</label>
                        <div class="col-sm-10">
                            <select name="semester" class="form-control" id="semester" required>
                                <option value="1">Mid</option>
                                <option value="2">Final</option>
                            </select>
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary" id="tbSimpanKd">Simpan</button>
                    <button type="button" class="btn btn-default pull-right" data-dismiss="modal">Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script type="text/javascript">
    var id_guru_mapel = <?php echo (int) $id_guru_mapel; ?>;

    function escapeHtml(text) {
        return String(text === null || text === undefined ? '' : text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    $(document).on("ready", function () {
        view_kd(0, 0);
        list_kd();

        $('#list_kd li').on('click', function () {
            $('li.active').removeClass('active');
            $(this).addClass('active');
        });
        $("#f_input_nilai").on("submit", function () {
            if ($("#tbSimpan").prop("disabled")) {
                return false;
            }
            var data = $(this).serialize();

            $.ajax({
                type: "POST",
                dataType: "json",
                data: data,
                url: base_url + "<?php echo $url; ?>/simpan_nilai",
                beforeSend: function () {
                    $("#tbSimpan").attr("disabled", true);
                },
                success: function (r) {
                    if (r && r.status == "gagal") {
                        noti("danger", r.data);
                    } else if (r && r.status == "ok") {
                        $("#modal_data").modal('hide');
                        noti("success", r.data);
                    } else {
                        noti("danger", "Respon server tidak valid. Silakan login ulang dan coba lagi.");
                    }
                },
                error: function (xhr) {
                    noti("danger", "Gagal menyimpan nilai (HTTP " + xhr.status + "). Pastikan sesi login masih aktif.");
                },
                complete: function () {
                    $("#tbSimpan").attr("disabled", false);
                }
            });
            return false;
        });
    });

    function view_kd(id, kelas, jenis) {
        jenis = jenis || 'h';
        if (id == 0 && kelas == 0) {
            $("#load_nilai").html('<div class="alert alert-warning">Silakan pilih KD di samping</div>');
        } else {
            $("#id_mapel_kd").val(id);
            $("#jenis").val(jenis);

            $("#load_nilai").html("Loading...");
            $.ajax({
                type: "GET",
                dataType: "json",
                url: base_url + "<?php echo $url; ?>/ambil_siswa/" + kelas + "/" + id + "/" + jenis + "/" + id_guru_mapel,
                success: function (data) {
                    if (!data || data.status !== "ok") {
                        $("#load_nilai").html('<div class="alert alert-danger">' + escapeHtml((data && (data.data || data.message)) || "Gagal memuat data siswa.") + '</div>');
                        return;
                    }
                    $("#load_nilai").show('slow');

                    var html = '';
                    if (jenis == 'c') {
                        html = '<table class="table table-condensed table-bordered table-hover"><thead><tr><th width="5%">No</th><th width="15%">Nama</th><th width="35%">Progress</th><th width="35%">Need to Improve</th></tr></thead><tbody>';
                        var i = 1;
                        $.each(data.data, function (k, v) {
                            html += '<tr><td>' + i + '</td><td>' + escapeHtml(v.nama) + '</td><td><input name="id_siswa[]" type="hidden" value="' + parseInt(v.ids, 10) + '"><textarea name="nilai_mid[]" class="form-control input-sm" required>' + escapeHtml(v.nilai_mid) + '</textarea></td><td><textarea name="nilai[]" class="form-control input-sm" required>' + escapeHtml(v.nilai) + '</textarea></td></tr>';
                            i++;
                        });
                    } else {
                        html = '<table class="table table-condensed table-bordered table-hover"><thead><tr><th width="10%">No</th><th width="60%">Nama</th><th width="30%">Nilai</th></tr></thead><tbody>';
                        var i = 1;
                        $.each(data.data, function (k, v) {
                            html += '<tr><td>' + i + '</td><td>' + escapeHtml(v.nama) + '</td><td><input name="id_siswa[]" type="hidden" value="' + parseInt(v.ids, 10) + '"><input name="nilai[]" type="number" min="0" max="100" class="form-control input-sm" value="' + escapeHtml(v.nilai) + '" required></td></tr>';
                            i++;
                        });
                    }
                    html += '</tbody></table><p><button type="submit" class="btn btn-success" id="tbSimpan"><i class="fa fa-check"></i> Simpan</button> &nbsp; <a href="#" class="btn btn-warning" onclick="return view_kd(0, 0);"><i class="fa fa-minus-circle"></i> Batal</a></p>';
                    $("#load_nilai").html(html);
                },
                error: function (xhr) {
                    $("#load_nilai").html('<div class="alert alert-danger">Gagal memuat daftar siswa (HTTP ' + xhr.status + '). Pastikan sesi login masih aktif.</div>');
                }
            });
        }
        return false;
    }

    function edit(id) {
        if (id == 0) {
            $("#_mode").val('add');
        } else {
            $("#_mode").val('edit');
        }
        $("#kode").prop("readonly", true);
        $("#nama").prop("readonly", true);
        $("#tbSimpanKd").prop("disabled", true);
        $("#kode").val('');
        $("#nama").val('');
        $("#modal_data").modal('show');
        $.ajax({
            type: "GET",
            dataType: "json",
            url: base_url + "set_kd/edit/" + id,
            success: function (data) {
                if (data && data.data) {
                    $("#_id").val(data.data.id);
                    $("#mapel").val(data.data.id_mapel + "-" + data.data.tingkat);
                    $("#kd_jenis").val(data.data.jenis || 'P');
                    $("#kode").val(data.data.no_kd);
                    $("#nama").val(data.data.nama_kd);
                    $("#semester").val(data.data.mid_final);
                }
            },
            complete: function () {
                $("#kode").prop("readonly", false);
                $("#nama").prop("readonly", false);
                $("#tbSimpanKd").prop("disabled", false);
            }
        });
        return false;
    }

    function hapus(id) {
        if (id == 0) {
            noti("danger", "Silakan pilih datanya..!");
        } else {
            if (confirm('Anda yakin...?')) {
                $.ajax({
                    type: "GET",
                    url: base_url + "set_kd/hapus/" + id,
                    success: function () {
                        noti("success", "Berhasil dihapus...!");
                        list_kd();
                    }
                });
            }
        }
        return false;
    }

    function simpan_kd() {
        var data = $("#f_setmapel").serialize();

        $.ajax({
            type: "POST",
            dataType: "json",
            data: data,
            url: base_url + "set_kd/simpan",
            beforeSend: function () {
                $("#tbSimpanKd").attr("disabled", true);
            },
            success: function (r) {
                if (r && r.status == "gagal") {
                    noti("danger", r.data);
                } else {
                    $("#modal_data").modal('hide');
                    noti("success", r.data);
                    list_kd();
                }
            },
            error: function (xhr) {
                noti("danger", "Gagal menyimpan KD (HTTP " + xhr.status + ").");
            },
            complete: function () {
                $("#tbSimpanKd").attr("disabled", false);
            }
        });
        return false;
    }

    function list_kd() {
        $.ajax({
            type: "GET",
            dataType: "json",
            url: base_url + "n_preschool/list_kd/" + id_guru_mapel,
            beforeSend: function () {
                $("#list_kd_2").html('<i class="fa fa-spin fa-spinner"></i> Loading');
            },
            success: function (data) {
                var h = '';
                if ($.isArray(data) && data.length > 0) {
                    $.each(data, function (i, v) {
                        h += '<li class="list-group-item"><a href="#" onclick="return view_kd(' + parseInt(v.id, 10) + ', <?php echo (int) $detil_mp['id_kelas']; ?>);">(' + escapeHtml(v.no_kd) + ') ' + escapeHtml(v.nama_kd) + '</a><div class="pull-right"><a href="#" onclick="return edit(' + parseInt(v.id, 10) + ');" class="btn btn-xs btn-success"><i class="fa fa-pencil"></i> </a><a href="#" onclick="return hapus(' + parseInt(v.id, 10) + ');" class="btn btn-xs btn-danger"><i class="fa fa-remove"></i> </a></div></li>';
                    });
                } else {
                    h += '<div class="alert alert-info">KD Belum satupun diinputkan</div>';
                }

                $("#list_kd_2").html(h);
            },
            error: function () {
                $("#list_kd_2").html('<div class="alert alert-danger">Gagal memuat daftar KD. Silakan refresh halaman.</div>');
            }
        });
    }
</script>
