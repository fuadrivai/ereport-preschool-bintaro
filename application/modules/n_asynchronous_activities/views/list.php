<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<style>
.custom-tabs {
    background-color: #5b2a86;
    border-radius: 8px 8px 0 0;
    padding: 10px 20px 0;
    margin-bottom: 0;
    display: flex;
    gap: 15px;
}
.custom-tabs a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 8px 8px 0 0;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
}
.custom-tabs a:hover {
    color: white;
    background-color: rgba(255,255,255,0.1);
}
.custom-tabs a.active {
    background-color: #f4f3ef; /* Match body background or white if card */
    color: #5b2a86;
}
.card-content-wrapper {
    border-radius: 0 8px 8px 8px;
    margin-top: 0;
}
</style>
<div class="row">
    <div class="col-md-12">
        <div class="custom-tabs">
            <a href="<?php echo base_url('n_asynchronous_activities/journal'); ?>"><i class="fa fa-book"></i> Journal</a>
            <a href="<?php echo base_url('n_asynchronous_activities'); ?>" class="active"><i class="fa fa-lightbulb-o"></i> Activities</a>
        </div>
        <div class="card card-content-wrapper">
            <div class="header">
                <h4 class="title">Asynchronous Activities</h4>
                <p class="category">Daftar tugas Asynchronous kelas <?php echo $nama_kelas; ?></p>
            </div>
            <div class="content">
                <a href="#" class="btn btn-primary btn-sm" onclick="return m_add();"><i class="fa fa-plus"></i> Tambah Activity</a>
                <br><br>
                <?php if(!empty($data_activities)){ ?>
                    <?php 
                    $current_date = '';
                    foreach($data_activities as $d){ 
                        $activity_date = date('l, F d', strtotime($d['created_at']));
                        if($current_date != $activity_date){
                            $current_date = $activity_date;
                            echo "<h4 style='margin-top: 20px; margin-bottom: 10px; font-weight: 600; color: #333;'>$current_date</h4>";
                        }
                    ?>
                    
                    <div class="panel panel-default" style="border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 15px; border: 1px solid #e3e3e3;">
                        <div class="panel-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div style="background: #f8f9fa; border: 1px solid #eee; border-radius: 8px; height: 120px; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                                        <?php if(!empty($d['link_activities'])){ ?>
                                        <img src="https://image.thum.io/get/maxAge/12/width/700/<?php echo ($d['link_activities']); ?>" 
                                             alt="Preview" 
                                             style="width: 100%; height: 100%; object-fit: c    over; border-radius: 8px;"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="display:none; width:100%; height:100%; align-items:center; justify-content:center;">
                                            <i class="pe-7s-notebook" style="font-size: 40px; color: #ccc;"></i>
                                        </div>
                                        <?php } else { ?>
                                        <i class="pe-7s-notebook" style="font-size: 40px; color: #ccc;"></i>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="pull-right">
                                        <?php if(!empty($d['link_activities'])){ ?>
                                        <a href="<?php echo $d['link_activities']; ?>" target="_blank" class="btn btn-default btn-sm" style="border-radius: 20px; font-weight: bold; border-color: #ccc; color: #333;">Start <i class="fa fa-arrow-right"></i></a>
                                        <?php } ?>
                                        <a href="<?php echo base_url(); ?>n_asynchronous_activities/detail/<?php echo $d['id']; ?>" class="btn btn-primary btn-sm" style="background-color: #5b2a86; border-color: #5b2a86; border-radius: 20px; font-weight: bold;">View Responses</a>
                                    </div>
                                    <h4 style="margin-top: 0; font-weight: bold; color: #222;"><?php echo htmlspecialchars($d['title']); ?></h4>
                                    
                                    <div style="margin-top: 25px; font-size: 13px; color: #666; display: flex; flex-wrap: wrap; gap: 15px;">
                                        <span><i class="fa fa-check-circle text-success" style="font-size: 16px; vertical-align: middle;"></i> <?php echo $d['count_completed']; ?> Completed</span>
                                        <span><i class="fa fa-check-circle-o text-success" style="font-size: 16px; vertical-align: middle;"></i> <?php echo $d['count_waiting']; ?> Waiting for Review</span>
                                        <span><i class="fa fa-check-square-o text-warning" style="font-size: 16px; vertical-align: middle;"></i> 0 Drafts</span>
                                        <span>— <?php echo $d['count_not_started']; ?> Not Started</span>
                                    </div>
                                    
                                    <div style="margin-top: 25px; font-size: 13px; color: #777; display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <i class="fa fa-users" style="margin-right: 5px;"></i> Assigned to All Students
                                        </div>
                                        <div class="dropdown">
                                            <a href="#" class="dropdown-toggle" data-toggle="dropdown" style="color: #333; font-size: 20px; text-decoration: none;">&bull;&bull;&bull;</a>
                                            <ul class="dropdown-menu dropdown-menu-right" style="border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                                                <li>
                                                    <textarea id="desc_<?php echo $d['id']; ?>" style="display:none;"><?php echo htmlspecialchars($d['description']); ?></textarea>
                                                    <a href="#" onclick="return m_edit(<?php echo $d['id']; ?>,'<?php echo addslashes($d['title']); ?>','<?php echo addslashes($d['link_activities']); ?>','<?php echo date('Y-m-d', strtotime($d['deadline'])); ?>');"><i class="fa fa-edit"></i> Edit</a>
                                                </li>
                                                <li><a href="#" onclick="return hapus(<?php echo $d['id']; ?>);"><i class="fa fa-trash text-danger"></i> <span class="text-danger">Hapus</span></a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="alert alert-info text-center" style="border-radius: 8px;">Belum ada data</div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal_data" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Form Activity</h4>
      </div>
      <form id="form_data" method="post">
          <div class="modal-body">
                <input type="hidden" name="mode_form" id="mode_form">
                <input type="hidden" name="id" id="id_activity">
                
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Link Activities</label>
                    <input type="text" name="link_activities" id="link_activities" class="form-control">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-group" style="display: none;">
                    <label>Deadline</label>
                    <input type="date" name="deadline" id="deadline" class="form-control" value="2099-12-31">
                </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="btn_simpan">Simpan</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script type="text/javascript">
function m_add() {
    $('#mode_form').val('add');
    $('#id_activity').val('');
    $('#title').val('');
    $('#link_activities').val('');
    $('#description').summernote('code', '');
    $('#deadline').val('2099-12-31');
    $('#modal_data').modal('show');
    return false;
}

function m_edit(id, title, link, deadline) {
    $('#mode_form').val('edit');
    $('#id_activity').val(id);
    $('#title').val(title);
    $('#link_activities').val(link);
    $('#description').summernote('code', $('#desc_' + id).val());
    $('#deadline').val(deadline ? deadline : '2099-12-31');
    $('#modal_data').modal('show');
    return false;
}

function hapus(id) {
    if(!confirm('Apakah anda yakin ingin menghapus data ini? Data yang dihapus tidak dapat dikembalikan!')) {
        return false;
    }
    $.ajax({
        type: "GET",
        url: "<?php echo base_url(); ?>n_asynchronous_activities/hapus/"+id,
        dataType: "json",
        success: function(response){
            if(response.status == "ok"){
                noti('success', response.data);
                setTimeout(function(){
                    window.location.href = window.location.href.split('?')[0];
                }, 1200);
            } else {
                alert('Gagal menghapus data.');
            }
        }
    });
    return false;
}

$(document).ready(function() {
    $('#description').summernote({
        height: 200,
        toolbar: [
          ['style', ['style']],
          ['font', ['bold', 'underline', 'clear']],
          ['color', ['color']],
          ['para', ['ul', 'ol', 'paragraph']],
          ['table', ['table']],
          ['insert', ['link']],
          ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    $('#form_data').submit(function(e) {
        e.preventDefault();
        
        // Ensure Summernote content is synced to the underlying textarea
        $('#description').val($('#description').summernote('code'));
        
        $('#btn_simpan').html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        $('#btn_simpan').attr('disabled', true);
        
        $.ajax({
            type: "POST",
            url: "<?php echo base_url(); ?>n_asynchronous_activities/simpan",
            data: $(this).serialize(),
            dataType: "json",
            success: function(response) {
                $('#btn_simpan').html('Simpan');
                $('#btn_simpan').attr('disabled', false);
                
                if(response.status == "ok") {
                    $('#modal_data').modal('hide');
                    noti('success', response.data);
                    setTimeout(function(){
                        window.location.href = window.location.href.split('?')[0];
                    }, 1200);
                } else {
                    Swal.fire('Gagal!', 'Terjadi kesalahan.', 'error');
                }
            },
            error: function() {
                Swal.fire('Gagal!', 'Terjadi kesalahan pada server.', 'error');
                $('#btn_simpan').html('Simpan');
                $('#btn_simpan').attr('disabled', false);
            }
        });
    });
});
</script>
