<style type="text/css">
    .ctr {text-align: center}
    .nso {}
</style>
<div class="">
    <div class="col-md-12">
        <p>
            <!--<a href="<?php echo base_url()."/".$url; ?>/cetak/<?php echo $this->uri->segment(3); ?>" class="btn btn-warning" target="_blank">Cetak</a>-->
        </p>
    </div>

    <div class="col-md-12">
        <div class="card">
            <div class="header">
                <h4 class="title">Report Card</h4>
            </div>
            <div class="content">  

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="40%">Name</th>
                            <th width="50%">View</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php 

                        $no = 1;
                        if (!empty($siswa_kelas)) {
                            foreach ($siswa_kelas as $sk) {
                                foreach ($tahun as $th){
                                    $thn = $th['tahun'];
                                    if (substr((string) $sk['ta'], 0, 4) !== substr((string) $thn, 0, 4)) {
                                        continue;
                                    }
                                    $smt = $thn % 10;
                                    $tglmid = new DateTime($th['tgl_raport']);
                                    $tglfinal = new DateTime($th['tgl_raport_kelas3']);
                                    $today = new DateTime();
                                    
                                ?>
                            <tr>
                                <td><?php echo $no; ?></td>
                                <td><?php echo "Semester ".$smt." / ".$sk['ta']."-".($sk['ta']+1); ?></td>
                                <td>
                                    
                                    <?php if ($tglmid <= $today) { ?>
                                        <a href="<?php echo htmlspecialchars(site_url('cetak_raport_pts/cetak_preschool/' . rawurlencode($sk['id_siswa']) . '/' . rawurlencode($thn)), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-success btn-sm" target="_blank"><i class="fa fa-print"></i> Midterm Report</a>
                                        <?php
                                    } ?>
                                    <?php if ($tglfinal <= $today) { ?>
                                    
                                    <a href="<?php echo htmlspecialchars(site_url('cetak_raport/cetak/' . rawurlencode($sk['id_siswa']) . '/' . rawurlencode($thn)), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-success btn-sm" target="_blank"><i  class="fa fa-print"></i> Final Report  </a>
                                    <?php
                                    }?>
                                    <?php if($sk['tingkat']!=1){?>
                                        <a style="<?=$thn == 20251?"display:none":""?>" href="<?php echo htmlspecialchars(site_url('cetak_raport/cetak_projek/' . rawurlencode($sk['id_siswa']) . '/' . rawurlencode($thn)), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-success btn-sm" target="_blank"><i  class="fa fa-print"></i> Project P5</a>
                                    <?php }?>
                                </td>
                            </tr>
                        <?php 
                                    $no++;
                                }
                            }
                        } else {
                            echo '<tr><td colspan="3">Belum ada data siswa</td></tr>';
                        }
                        ?>

                        
                        
                    </tbody>
                    
                </table>
            </div>
        </div>
    </div>

</div>