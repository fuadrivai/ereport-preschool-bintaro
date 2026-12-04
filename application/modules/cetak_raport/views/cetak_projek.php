<page backtop="20mm" backbottom="17mm" backleft="25mm" backimg="https://report.mhis.link/images/hanya_logo_op.png" backimgw="50%">
	<page_header><br>
		<img src="https://report.mhis.link/images/logo_MH_preschool.png" width="200" style="margin-left:20px">
	</page_header>
	<style type="text/css">
		body {
			font-family: freeserif;
			font-size: 11pt;
			width: 8.5in
		}

		.table {
			border-collapse: collapse;
			border: solid 1px #999;
			width: 100%
		}

		.table tr td,
		.table tr th {
			font-family: freeserif;
			border: solid 1px #000;
			padding: 3px;
		}

		.table tr th {
			font-weight: bold;
			text-align: center
		}

		.rgt {
			text-align: right;
		}

		.ctr {
			text-align: center;
		}

		.tbl {
			font-weight: bold
		}

		table tr td {
			vertical-align: top
		}

		.font_kecil {
			font-size: 12px
		}
	</style>
	<table>
		<tr>
			<td colspan="6">
				<p>
				<h3 style="text-align: center;">HASIL PENCAPAIAN KOMPETENSI PESERTA DIDIK</h3>
				</p>
			</td>
		</tr>
		<tr>
			<td style="width:100px">Nama Sekolah</td>
			<td>:</td>
			<td style="font-weight: bold; width:300px">
				<?php echo $this->config->item('nama_sekolah'); ?>
			</td>
			<td>Kelas</td>
			<td>:</td>
			<td style="font-weight: bold;width:100px">
				<?php echo strtoupper($wali_kelas['nmkelas']); ?>
			</td>
		</tr>
		<tr>
			<td style="width:100px">Alamat Sekolah</td>
			<td>:</td>
			<td style=" width:300px">
				<?php echo $this->config->item('alamat_sekolah'); ?>
			</td>
			<td>Fase</td>
			<td>:</td>
			<td style="font-weight: bold;">
				Fondasi
			</td>
		</tr>
		<tr>
			<td style="width:100px">Nama Siswa</td>
			<td>:</td>
			<td style="font-weight: bold; width:300px">
				<?php echo $det_siswa['nama']; ?>
			</td>
			<td>Tahun Pelajaran</td>
			<td>:</td>
			<td style="font-weight: bold;">
				<?php echo $ta; ?>
			</td>
		</tr>
		<tr>
			<td style="width:100px">NIS / NISN</td>
			<td>:</td>
			<td style="font-weight: bold; width:300px">
				<?php echo $det_siswa['nis'] . " / " . $det_siswa['nisn']; ?>
			</td>
			<td colspan="3"></td>
		</tr>
		<tr>
			<td colspan="6"><br><br></td>
		</tr>
	</table>
	<table>
		<?php echo $projek; ?>
	</table>
	<page backtop="20mm" backbottom="7mm" backleft="25mm" backimg="https://report.mhis.link/images/hanya_logo_op.png" backimgw="50%">
	<page_header><br>
		<img src="https://report.mhis.link/images/logo_MH_preschool.png" width="200" style="margin-left:20px">
	</page_header>
	<?php
			if (!empty($nama_projek)) {
				$no = 1;
				foreach ($nama_projek as $n_p) {

					?>
					<table class="table">
                			<thead>
                				<tr>
                					<th style="padding: 15px 10px;width:200px" colspan="2"><?php echo $n_p['nama']; ?></th>
                					<th style="padding: 15px 10px;width:55px" colspan="2">Mulai Berkembang</th>
                					<th style="padding: 15px 10px;width:55px" colspan="2">Sedang Berkembang</th>
                					<th style="padding: 15px 10px;width:55px" colspan="2">Berkembang Sesuai Harapan</th>
                					<th style="padding: 15px 10px;width:55px" colspan="2">Berkembang Sangat Baik</th>
                							
                				</tr>
                			</thead>
                			<tbody>
                			    <?php
                			    $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_kelompok a
                                        INNER JOIN t_guru_kelompok b ON a.id = b.id_kelompok
                                        INNER JOIN m_guru c ON b.id_guru = c.id
                                        WHERE kelompok = '" . $n_p['p_singkat'] . "' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $det_siswa['idkelas'] . "' ORDER BY kkm ASC")->result_array();
                                foreach ($q_mapel as $i => $m) {
                                $kkmx = $m['kkm'];
                                $idx = $m['id'];
                			    ?>
                			    <tr>
                                <td colspan="10"><b><?php echo $m['nama']; ?></b></td>
                                </tr>
                                <?php
                                foreach ($nilai_projek[$idx]['h'] as $aspect) {
                                $aspect_array = explode("//", $aspect);
                                ?>
                                <tr>
                                <td colspan="2" style="padding: 15px 10px;width:200px;text-align: justify;"><?php echo $aspect_array[1]; ?></td>
                                <?php
                                if ($aspect_array[0] == 1) {
                                ?>
                                <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                </tr>
                                <?php }elseif ($aspect_array[0] == 2) { ?>
                                <td colspan="2"></td>
                                <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                </tr>
                                <?php }elseif ($aspect_array[0] == 3) { ?>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                                <td colspan="2"></td>
                                </tr>
                                <?php }else{ ?>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                <td colspan="2"></td>
                                <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                                </tr>
                                <? }
                                } ?>
                                <? } ?>
                				<tr>
                				    <td colspan="10" style="text-align: justify;width:400px;text-align:justify;"><b>Catatan Proses:</b><br><br>
                				    <?php
                				    $decode  = urldecode($n_p['p_singkat']);
                				    $kelompok = explode(' ', $decode);
                			    $q_mapel = $this->db->query("SELECT catatan_final FROM t_catatan_projek
                                        WHERE id_kelompok like  '%" . $kelompok[0] . "%' AND ta = '" . $tasm . "' AND id_siswa= '" . $det_siswa['idsiswa'] . "'")->result_array();
                                    foreach ($q_mapel as $i) {
                                        ?>
                                        <?php echo $i['catatan_final']; } ?>
                				    </td>
                				    
                				</tr>
                			</tbody>
                	</table>
                	<br><br>
                	<?php
					$no++;
				}
			}
			?>
	
	<page backtop="20mm" backbottom="17mm" backleft="25mm" backimg="https://report.mhis.link/images/hanya_logo_op.png" backimgw="50%">
	<page_header><br>
		<img src="https://report.mhis.link/images/logo_MH_preschool.png" width="200" style="margin-left:20px">
	</page_header>
	
		<table>
		<tr>
			<td style="width:200px;text-align: center;">
            Acknowledged by,
				<br><br><br><br><br><br>
				<u><b>
						<?php echo $det_raport['nama_kepsek']; ?>
					</b></u><br>
				Preschool Principal
				<br>
			</td>
			<td style="width:200px;text-align: center;">

			</td>
			<td></td>
			<td style="text-align: center;">
				<?php
				if ($wali_kelas['tingkat'] != 9) {
					?>
					<?php echo $this->config->item('kota'); ?>,
					<?php echo tjs($det_raport['tgl_raport_kelas3'], "l"); ?><br>
				<?php } else { ?>
					<?php echo $this->config->item('kota'); ?>,
					<?php echo tjs($det_raport['tgl_raport_kelas3'], "l"); ?><br>
				<?php } ?>
				<br><br><br><br><br>
				<u><b>
						<?php echo $wali_kelas['nmguru']; ?><br>
					</b></u>Homeroom Teacher<br>
			</td>
		</tr>
        <tr>
			<td style="text-align: center;">
			</td>
			<td style="text-align: center;">
            Mengetahui,<br>
            Orangtua / Wali
				<br><br><br><br><br><br>
				<u><b>(&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;)
					</b></u><br><br>
				Tgl:....................................
				<br>
			</td>
			<td></td>
			<td style="text-align: center;">
			</td>
		</tr>
	</table>



</page>