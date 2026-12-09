<?php
defined('BASEPATH') or exit('No direct script access allowed');

class N_preschool extends CI_Controller
{
    private $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');
        $this->d['admlevel'] = $this->session->userdata($this->sespre . 'level');
        $this->d['admkonid'] = $this->session->userdata($this->sespre . 'konid');
        $this->d['url'] = 'n_preschool';
        $this->d['idnya'] = 'setmapel';
        $this->d['nama_form'] = 'f_setmapel';

        $get_tasm = $this->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $this->d['tasm'] = isset($get_tasm['tahun']) ? (string) $get_tasm['tahun'] : '';
        $this->d['semester'] = substr($this->d['tasm'], -1, 1);
        $this->d['tahun'] = substr($this->d['tasm'], 0, 4);

        $this->kolom_xl = array(
            'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M',
            'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',
            'AA', 'AB', 'AC', 'AD', 'AE', 'AF', 'AG', 'AH', 'AI', 'AJ', 'AK', 'AL', 'AM',
            'AN', 'AO', 'AP', 'AQ', 'AR', 'AS', 'AT', 'AU', 'AV', 'AW', 'AX', 'AY', 'AZ',
            'BA', 'BB', 'BC', 'BD', 'BE', 'BF', 'BG', 'BH', 'BI', 'BJ', 'BK', 'BL', 'BM',
            'BN', 'BO', 'BP', 'BQ', 'BR', 'BS', 'BT', 'BU', 'BV', 'BW', 'BX', 'BY', 'BZ'
        );
        $this->d['id_guru_mapel'] = 0;

        $ajax_methods = array('simpan_nilai', 'ambil_siswa', 'list_kd', 'hapus');
        $is_ajax = in_array($this->router->fetch_method(), $ajax_methods, true);
        $this->ready = $this->ensure_auth($is_ajax);
    }

    private function ensure_auth($is_ajax)
    {
        $valid = (bool) $this->session->userdata($this->sespre . 'valid');
        $user = (string) $this->session->userdata($this->sespre . 'user');
        $level = (string) $this->d['admlevel'];
        $konid = (int) $this->d['admkonid'];

        if (!$valid || $user === '' || ($level !== 'guru' && $level !== 'admin') || ($level === 'guru' && $konid <= 0)) {
            if ($is_ajax) {
                j(array('status' => 'gagal', 'data' => 'Sesi login Anda telah berakhir. Silakan refresh halaman dan login kembali.'));
                return false;
            }
            redirect('login');
            exit;
        }
        return true;
    }

    /**
     * Resolve t_guru_mapel from "{id_mapel}-{id_kelas}" or "{id_mapel}-{id_kelas}-{id_guru_mapel}".
     */
    private function resolve_detil_guru($bawa, $tasm = null)
    {
        $tasm = $tasm === null ? $this->d['tasm'] : (string) $tasm;
        $pc_bawa = explode('-', (string) $bawa);
        $id_mapel = isset($pc_bawa[0]) ? (int) $pc_bawa[0] : 0;
        $id_kelas = isset($pc_bawa[1]) ? (int) $pc_bawa[1] : 0;
        $id_gm = isset($pc_bawa[2]) ? (int) $pc_bawa[2] : 0;

        $base_select = "SELECT a.id, a.id_guru, a.id_mapel, a.id_kelas, b.nama AS nmmapel, b.lang, b.kkm,
                               c.nama AS nmkelas, c.tingkat, d.nama AS nmguru
                        FROM t_guru_mapel a
                        INNER JOIN m_mapel b ON a.id_mapel = b.id
                        INNER JOIN m_kelas c ON a.id_kelas = c.id
                        INNER JOIN m_guru d ON a.id_guru = d.id";

        if ($id_gm > 0) {
            if ($this->d['admlevel'] === 'guru') {
                return $this->db->query(
                    $base_select . " WHERE a.id = ? AND a.id_guru = ? LIMIT 1",
                    array($id_gm, (int) $this->d['admkonid'])
                )->row_array();
            }
            return $this->db->query($base_select . " WHERE a.id = ? LIMIT 1", array($id_gm))->row_array();
        }

        if ($id_mapel <= 0 || $id_kelas <= 0) {
            return null;
        }

        if ($this->d['admlevel'] === 'guru') {
            return $this->db->query(
                $base_select . " WHERE b.id = ? AND c.id = ? AND a.tasm = ? AND a.id_guru = ? ORDER BY a.id ASC LIMIT 1",
                array($id_mapel, $id_kelas, $tasm, (int) $this->d['admkonid'])
            )->row_array();
        }

        return $this->db->query(
            $base_select . " WHERE b.id = ? AND c.id = ? AND a.tasm = ? ORDER BY a.id ASC LIMIT 1",
            array($id_mapel, $id_kelas, $tasm)
        )->row_array();
    }

    private function get_detil_mp_by_id($id_guru_mapel)
    {
        $sql = "SELECT a.*, b.nama AS nmmapel, c.nama AS nmkelas, c.tingkat
                FROM t_guru_mapel a
                INNER JOIN m_mapel b ON a.id_mapel = b.id
                INNER JOIN m_kelas c ON a.id_kelas = c.id
                WHERE a.id = ?";
        $params = array((int) $id_guru_mapel);

        if ($this->d['admlevel'] === 'guru') {
            $sql .= " AND a.id_guru = ?";
            $params[] = (int) $this->d['admkonid'];
        }
        $sql .= " LIMIT 1";

        return $this->db->query($sql, $params)->row_array();
    }

    private function get_kd_list($id_mapel, $tingkat, $semester)
    {
        return $this->db->query(
            "SELECT *
             FROM t_mapel_kd
             WHERE id_mapel = ?
               AND tingkat = ?
               AND semester = ?
               AND jenis = 'P'
             ORDER BY id ASC",
            array((int) $id_mapel, (int) $tingkat, (string) $semester)
        )->result_array();
    }

    public function cetak($bawa, $tasm = 0)
    {
        if (!$this->ready) {
            return;
        }

        $tasm = $tasm == 0 ? $this->d['tasm'] : (string) $tasm;
        $semester = substr($tasm, 4, 1);
        $ta = substr($tasm, 0, 4);

        $detil_guru = $this->resolve_detil_guru($bawa, $tasm);
        if (empty($detil_guru)) {
            show_error('Data mata pelajaran kelas tidak ditemukan atau Anda tidak memiliki akses.', 404);
            return;
        }

        $id_mapel = (int) $detil_guru['id_mapel'];
        $id_kelas = (int) $detil_guru['id_kelas'];
        $id_gm = (int) $detil_guru['id'];

        $q_siswa_kelas = $this->db->query(
            "SELECT a.id_siswa, b.nama AS nmsiswa
             FROM t_kelas_siswa a
             INNER JOIN m_siswa b ON a.id_siswa = b.id
             WHERE a.id_kelas = ? AND a.ta = ?
             ORDER BY b.nama ASC",
            array($id_kelas, $ta)
        )->result_array();

        $q_nilai_harian = $this->db->query(
            "SELECT d.nama AS nmsiswa, a.id_mapel_kd, a.id_siswa, a.catatan,
                    IF(a.jenis='h', CONCAT(a.nilai,'//',b.nama_kd), a.nilai) AS nilai
             FROM t_nilai a
             LEFT JOIN t_mapel_kd b ON a.id_mapel_kd = b.id
             INNER JOIN t_kelas_siswa c ON a.id_siswa = c.id_siswa AND LEFT(a.tasm, 4) = c.ta
             INNER JOIN m_siswa d ON c.id_siswa = d.id
             WHERE c.id_kelas = ? AND a.id_guru_mapel = ? AND a.jenis = 'h' AND a.tasm = ?
             ORDER BY d.nama ASC",
            array($id_kelas, $id_gm, $tasm)
        )->result_array();

        $q_nilai_ta = $this->db->query(
            "SELECT d.nama AS nmsiswa, a.jenis, a.id_siswa, a.nilai
             FROM t_nilai a
             INNER JOIN t_kelas_siswa c ON a.id_siswa = c.id_siswa AND LEFT(a.tasm, 4) = c.ta
             INNER JOIN m_siswa d ON c.id_siswa = d.id
             WHERE c.id_kelas = ? AND a.id_guru_mapel = ? AND a.jenis != 'h' AND a.tasm = ?
             ORDER BY d.id ASC",
            array($id_kelas, $id_gm, $tasm)
        )->result_array();

        $q_kd_guru_ini = $this->get_kd_list($id_mapel, $detil_guru['tingkat'], $semester);

        $d_kd = array();
        foreach ($q_kd_guru_ini as $v) {
            $idx = (int) $v['id'];
            $d_kd[$idx]['kode'] = $v['no_kd'];
            $d_kd[$idx]['nama_kd'] = $v['nama_kd'];
        }

        $d_nilai = array();
        foreach ($q_siswa_kelas as $dk) {
            $idx1 = (int) $dk['id_siswa'];
            $d_nilai[$idx1]['nama'] = $dk['nmsiswa'];
            $d_nilai[$idx1]['uts'] = 0;
            $d_nilai[$idx1]['uas'] = 0;
        }

        foreach ($q_nilai_harian as $d) {
            $pc_nilai_h = explode('//', (string) $d['nilai']);
            $idx1 = (int) $d['id_siswa'];
            $idx2 = (int) $d['id_mapel_kd'];
            $d_nilai[$idx1]['nama'] = $d['nmsiswa'];
            $d_nilai[$idx1]['h'][$idx2]['nilai_huruf'] = nilai_huruf($detil_guru['kkm'], $pc_nilai_h[0]);
            $d_nilai[$idx1]['h'][$idx2]['nilai_pre'] = nilai_pre($detil_guru['kkm'], $pc_nilai_h[0], $detil_guru['lang']);
            $d_nilai[$idx1]['h'][$idx2]['nilai_angka'] = $pc_nilai_h[0];
            $d_nilai[$idx1]['h'][$idx2]['nilai'] = $d['nilai'];
        }

        foreach ($q_nilai_ta as $e) {
            $idx1 = (int) $e['id_siswa'];
            if ($e['jenis'] == 't') {
                $d_nilai[$idx1]['uts'] = $e['nilai'];
            } else if ($e['jenis'] == 'a') {
                $d_nilai[$idx1]['uas'] = $e['nilai'];
            }
        }

        $jml_kd = count($d_kd);

        $html = '<p align="left"><b>REKAP NILAI PENGETAHUAN</b>
                <br>
                Mata Pelajaran : ' . $detil_guru['nmmapel'] . ', Kelas : ' . $detil_guru['nmkelas'] . ', Guru : ' . $detil_guru['nmguru'] . ', Tahun Pelajaran: ' . $tasm . '<hr style="border: solid 1px #000; margin-top: -10px"></p>
                <table class="table"><thead><tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Nama</th>
                <th colspan="' . max(1, $jml_kd) . '">Kode KD</th>
                <th rowspan="2">Rata-rata UH</th>
                <th rowspan="2">UTS</th>
                <th rowspan="2">UAS</th>
                <th colspan="4">Nilai Akhir</th>
                </tr>
                <tr>';

        if (!empty($d_kd)) {
            foreach ($d_kd as $kd) {
                $html .= '<th>' . $kd['kode'] . '</th>';
            }
        } else {
            $html .= '<th>-</th>';
        }

        $html .= '<th>Nilai</th><th>Predikat</th><th width="80">KKM <br>' . $detil_guru['kkm'] . '</th><th>Deskripsi</th></tr></thead><tbody>';

        if (!empty($d_nilai)) {
            $no = 1;
            foreach ($d_nilai as $ke => $dn) {
                $html .= '<tr><td class="ctr">' . $no . '</td><td>' . $dn['nama'] . '</td>';

                $jml_nilai_tugas = 0;
                $array1 = array();
                $desk = array();

                if (!empty($d_kd)) {
                    foreach ($d_kd as $k => $v) {
                        $id_kd = $k;
                        $nilai1 = empty($dn['h'][$id_kd]['nilai']) ? '' : $dn['h'][$id_kd]['nilai'];
                        if ($nilai1 !== '' && strpos($nilai1, '//') !== false) {
                            $array1[] = $nilai1;
                        }
                        $nilai_uh = empty($dn['h'][$id_kd]['nilai_angka']) ? '' : $dn['h'][$id_kd]['nilai_angka'];
                        $html .= '<td class="ctr">' . $nilai_uh . '</td>';
                        $jml_nilai_tugas += floatval($nilai_uh);
                    }

                    if (!empty($array1)) {
                        $arrayh = max($array1);
                        $arrayhmin = min($array1);
                        $pc_nilai_hmin = explode('//', $arrayhmin);
                        $pc_nilai_h = explode('//', $arrayh);
                        $lang_mapel = $detil_guru['lang'];
                        $_desk = nilai_pre($detil_guru['kkm'], $pc_nilai_h[0], $lang_mapel);
                        $do = do_lang($detil_guru['kkm'], $pc_nilai_h[0]);
                        if (isset($pc_nilai_h[1], $pc_nilai_hmin[1])) {
                            if ($lang_mapel == 'eng') {
                                $_desk1 = 'However, you ' . $do . ' continue to develop your comprehension on how to';
                                $desk[$_desk][] = 'on how to ' . $pc_nilai_h[1];
                                $desk[$_desk1][] = $pc_nilai_hmin[1];
                            } else {
                                $_desk1 = 'Akan tetapi, kamu harus tetap belajar dan banyak latihan di rumah untuk';
                                $desk[$pc_nilai_h[1]][] = 'dengan ' . $_desk;
                                $desk[$_desk1][] = $pc_nilai_hmin[1];
                            }
                        }
                    }
                } else {
                    $html .= '<td class="ctr">-</td>';
                }

                $txt_desk = array();
                foreach ($desk as $r => $s) {
                    $txt_desk[] = $r . ' ' . implode(', ', $s);
                }

                $nilai_akhir_kd = $jml_kd > 0 ? floatval(number_format($jml_nilai_tugas / $jml_kd)) : 0;
                $idsx = $ke;
                $nilai_pengetahuan = implode('; ', $txt_desk);
                $nilai_uts = !empty($d_nilai[$idsx]['uts']) ? floatval($d_nilai[$idsx]['uts']) : 0;
                $nilai_uas = !empty($d_nilai[$idsx]['uas']) ? floatval($d_nilai[$idsx]['uas']) : 0;

                $p_h = $this->config->item('pnp_h');
                $p_t = $this->config->item('pnp_t');
                $p_a = $this->config->item('pnp_a');
                $jml = $p_h + $p_t + $p_a;

                $p_h = $jml > 0 ? ($p_h / $jml) * 100 : 0;
                $p_t = $jml > 0 ? ($p_t / $jml) * 100 : 0;
                $p_a = $jml > 0 ? ($p_a / $jml) * 100 : 0;

                $na_np = round((($nilai_akhir_kd * $p_h) + ($nilai_uts * $p_t) + ($nilai_uas * $p_a)) / 100);
                $kkm = ($na_np < $detil_guru['kkm']) ? 'Tidak Tuntas' : 'Tuntas';

                $html .= '<td class="ctr">' . number_format($nilai_akhir_kd) . '</td>
                    <td class="ctr">' . number_format($nilai_uts) . '</td>
                    <td class="ctr">' . number_format($nilai_uas) . '</td>
                    <td class="ctr">' . number_format($na_np) . '</td>
                    <td class="ctr">' . nilai_huruf($detil_guru['kkm'], $na_np) . '</td>
                    <td class="ctr">' . $kkm . '</td>
                    <td>Ananda ' . strtoupper($dn['nama']) . ', ' . $nilai_pengetahuan . '</td></tr>';

                $no++;
            }
        } else {
            $html .= '<tr><td colspan="' . ($jml_kd + 7) . '">Belum ada data</td></tr>';
        }

        $html .= '</tbody></table>';
        $this->d['html'] = $html;
        $this->load->view('cetak', $this->d);
    }

    public function import($bawa)
    {
        if (!$this->ready) {
            return;
        }

        $detil_guru = $this->resolve_detil_guru($bawa);
        if (empty($detil_guru)) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Data mata pelajaran kelas tidak ditemukan atau bukan wewenang akun Anda.</div>');
            redirect('view_mapel');
            return;
        }

        $id_mapel = (int) $detil_guru['id_mapel'];
        $id_kelas = (int) $detil_guru['id_kelas'];
        $id_gm = (int) $detil_guru['id'];

        $q_siswa_kelas = $this->db->query(
            "SELECT a.id_siswa, b.nama AS nmsiswa
             FROM t_kelas_siswa a
             INNER JOIN m_siswa b ON a.id_siswa = b.id
             WHERE a.id_kelas = ? AND a.ta = ?
             ORDER BY b.nama ASC",
            array($id_kelas, $this->d['tahun'])
        )->result_array();

        $q_kd_guru_ini = $this->get_kd_list($id_mapel, $detil_guru['tingkat'], $this->d['semester']);
        if (empty($q_kd_guru_ini)) {
            $this->session->set_flashdata('k', '<div class="alert alert-warning">Topik / KD masih kosong. Silakan tambahkan KD terlebih dahulu sebelum mengunduh Excel.</div>');
            redirect('n_preschool/index/' . $id_gm);
            return;
        }

        if (empty($q_siswa_kelas)) {
            $this->session->set_flashdata('k', '<div class="alert alert-warning">Belum ada siswa di kelas ini.</div>');
            redirect('n_preschool/index/' . $id_gm);
            return;
        }

        $q_nilai_harian = $this->db->query(
            "SELECT a.id_mapel_kd, a.id_siswa, a.nilai
             FROM t_nilai a
             WHERE a.id_guru_mapel = ? AND a.jenis = 'h' AND a.tasm = ?",
            array($id_gm, $this->d['tasm'])
        )->result_array();

        $d_kd = array();
        foreach ($q_kd_guru_ini as $v) {
            $idx = (int) $v['id'];
            $d_kd[$idx]['kode'] = $v['no_kd'];
            $d_kd[$idx]['nama_kd'] = $v['nama_kd'];
        }

        // Seed every enrolled student so students with no scores yet are never omitted.
        $d_nilai = array();
        foreach ($q_siswa_kelas as $dk) {
            $idx1 = (int) $dk['id_siswa'];
            $d_nilai[$idx1]['nama'] = $dk['nmsiswa'];
            $d_nilai[$idx1]['h'] = array();
        }

        foreach ($q_nilai_harian as $d) {
            $idx1 = (int) $d['id_siswa'];
            $idx2 = (int) $d['id_mapel_kd'];
            if (isset($d_nilai[$idx1])) {
                $d_nilai[$idx1]['h'][$idx2]['nilai_angka'] = $d['nilai'];
            }
        }

        $this->load->library('excel');
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getProperties()->setCreator('MHIS e-Report')
            ->setLastModifiedBy('MHIS e-Report')
            ->setTitle('Nilai Preschool - ' . $detil_guru['nmmapel'])
            ->setSubject('Nilai Preschool');

        $objPHPExcel->setActiveSheetIndex(0);
        $sheet = $objPHPExcel->getActiveSheet();
        $sheet->setTitle('Worksheet');

        $sheet->setCellValue('A1', 'Hanya isi pada cell dengan background HIJAU');
        $sheet->setCellValue('A2', 'Cukup isikan di isian nilai Per KD (angka 1-4)');
        $sheet->getRowDimension('7')->setRowHeight(30);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $sheet->getStyle('A1:A2')->getFont()->setSize(16);
        $sheet->getStyle('A1:A2')->getFont()->getColor()->setARGB(PHPExcel_Style_Color::COLOR_RED);

        $sheet->setCellValue('A4', 'ID Mapel');
        $sheet->setCellValue('B4', $id_mapel);
        $sheet->setCellValue('C4', ': ' . $detil_guru['nmmapel']);
        $sheet->setCellValue('A5', 'ID Guru');
        $sheet->setCellValue('B5', (int) $detil_guru['id_guru']);
        $sheet->setCellValue('C5', ': ' . $detil_guru['nmguru']);
        $sheet->setCellValue('A6', 'ID Kelas');
        $sheet->setCellValue('B6', $id_kelas);
        $sheet->setCellValue('C6', ': ' . $detil_guru['nmkelas']);

        $sheet->getStyle('C4:C6')->getFont()->setBold(true);
        $sheet->getStyle('B4:B6')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B4:B6')->getFont()->setBold(true);
        $sheet->getStyle('B4:B6')->getFont()->getColor()->setARGB('ffffff');

        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getStyle('7')->getFont()->setBold(true);
        $sheet->getStyle('7')->getFont()->setSize(11);

        $sheet->setCellValue('A7', 'No');
        $sheet->setCellValue('B7', 'Nama');

        $kolom_awal = 2;
        $kolom = $kolom_awal;
        foreach ($d_kd as $k) {
            $sheet->setCellValue($this->kolom_xl[$kolom] . '7', $k['kode']);
            $sheet->getColumnDimension($this->kolom_xl[$kolom])->setWidth(10);
            $kolom++;
        }

        $jml_kd = count($d_kd);
        // Hidden column for id_siswa
        $sheet->getColumnDimension($this->kolom_xl[$kolom])->setVisible(false);
        $kolom++;
        // Hidden columns for h-{id_kd}
        foreach ($d_kd as $k) {
            if (!empty($this->kolom_xl[$kolom])) {
                $sheet->getColumnDimension($this->kolom_xl[$kolom])->setVisible(false);
                $kolom++;
            }
        }

        $bds = 8;
        $no = 1;
        foreach ($d_nilai as $ke => $dn) {
            $sheet->setCellValue('A' . $bds, $no);
            $sheet->setCellValue('B' . $bds, $dn['nama']);

            $klm = $kolom_awal;
            foreach ($d_kd as $id_kd => $v) {
                $nilai_uh = isset($dn['h'][$id_kd]['nilai_angka']) && (int) $dn['h'][$id_kd]['nilai_angka'] > 0
                    ? (int) $dn['h'][$id_kd]['nilai_angka']
                    : '';
                $sheet->setCellValue($this->kolom_xl[$klm] . $bds, $nilai_uh);
                $klm++;
            }

            $sheet->setCellValue($this->kolom_xl[$klm] . $bds, (int) $ke);
            $klm++;

            foreach ($d_kd as $id_kd => $v) {
                $sheet->setCellValue($this->kolom_xl[$klm] . $bds, 'h-' . $id_kd);
                $klm++;
            }

            $bds++;
            $no++;
        }

        $koordinat_awal = 'C8';
        $koordinat_akhir = $this->kolom_xl[$kolom_awal + $jml_kd - 1] . ($bds - 1);

        $sheet->getStyle($koordinat_awal . ':' . $koordinat_akhir)->applyFromArray(
            array(
                'fill' => array(
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('argb' => '01ff80')
                )
            )
        );
        $sheet->getProtection()->setPassword('super90');
        $sheet->getProtection()->setSheet(true);
        $sheet->getProtection()->setSort(true);
        $sheet->getProtection()->setInsertRows(true);
        $sheet->getProtection()->setInsertColumns(true);
        $sheet->getProtection()->setFormatCells(true);
        $sheet->getStyle($koordinat_awal . ':' . $koordinat_akhir)->getProtection()->setLocked(PHPExcel_Style_Protection::PROTECTION_UNPROTECTED);

        $nama_file = 'NP_' . str_replace(' ', '', $detil_guru['nmkelas']) . '_' . str_replace(' ', '_', $detil_guru['nmmapel']) . '_' . str_replace(' ', '_', $detil_guru['nmguru']) . '.xlsx';
        $nama_file = preg_replace('/[^A-Za-z0-9._-]+/', '_', $nama_file);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $nama_file . '"');
        header('Cache-Control: max-age=0');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        die();
    }

    public function upload($bawa)
    {
        if (!$this->ready) {
            return;
        }

        $detil_guru = $this->resolve_detil_guru($bawa);
        if (empty($detil_guru)) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Data mata pelajaran kelas tidak ditemukan atau bukan wewenang akun Anda.</div>');
            redirect('view_mapel');
            return;
        }

        $this->d['bawa'] = $detil_guru;
        $this->d['id_kelas'] = (int) $detil_guru['id_kelas'];
        $this->d['bawa_param'] = (string) $bawa;
        $this->d['p'] = 'form';
        $this->load->view('template_utama', $this->d);
    }

    public function import_nilai()
    {
        if (!$this->ready) {
            return;
        }

        $id_guru_mapel = (int) $this->input->post('id_guru_mapel');
        $bawa_param = (string) $this->input->post('bawa_param');
        $detil_mp = $this->get_detil_mp_by_id($id_guru_mapel);

        if (empty($detil_mp)) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Data mapel guru tidak valid atau bukan wewenang akun Anda.</div>');
            redirect('view_mapel');
            return;
        }

        $redirect_upload = 'n_preschool/upload/' . ($bawa_param !== '' ? $bawa_param : ($detil_mp['id_mapel'] . '-' . $detil_mp['id_kelas'] . '-' . $detil_mp['id']));

        if (empty($_FILES['import_excel']) || $_FILES['import_excel']['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Upload gagal: file Excel tidak diterima server.</div>');
            redirect($redirect_upload);
            return;
        }

        $orig_name = (string) $_FILES['import_excel']['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        if ($ext !== 'xlsx' && $ext !== 'xls') {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Format file harus .xlsx atau .xls.</div>');
            redirect($redirect_upload);
            return;
        }

        $temp_dir = './upload/temp/';
        if (!is_dir($temp_dir)) {
            @mkdir($temp_dir, 0775, true);
        }

        $tmp = $temp_dir . uniqid('n_preschool_' . $id_guru_mapel . '_', true) . '.' . $ext;
        if (!@move_uploaded_file($_FILES['import_excel']['tmp_name'], $tmp)) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Gagal menyimpan file sementara di server.</div>');
            redirect($redirect_upload);
            return;
        }

        try {
            $this->load->library('excel');
            $read = PHPExcel_IOFactory::createReaderForFile($tmp);
            $read->setReadDataOnly(true);
            $excel = $read->load($tmp);

            $_sheet = $excel->getSheetByName('Worksheet');
            if ($_sheet === null) {
                $_sheet = $excel->getSheet(0);
            }
            if ($_sheet === null) {
                throw new RuntimeException('Worksheet tidak ditemukan di file Excel.');
            }

            $x_id_mapel = (int) round((float) $this->read_cell_text($_sheet, 'B4'));
            $x_id_guru = (int) round((float) $this->read_cell_text($_sheet, 'B5'));
            $x_id_kelas = (int) round((float) $this->read_cell_text($_sheet, 'B6'));

            if ($x_id_mapel !== (int) $detil_mp['id_mapel'] || $x_id_guru !== (int) $detil_mp['id_guru'] || $x_id_kelas !== (int) $detil_mp['id_kelas']) {
                $this->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">File Excel tidak cocok dengan mata pelajaran, guru, atau kelas yang dipilih.</div>'
                );
                redirect($redirect_upload);
                return;
            }

            $allowed_students = $this->get_class_student_map((int) $detil_mp['id_kelas'], $this->d['tahun']);
            if (empty($allowed_students)) {
                $this->session->set_flashdata('k', '<div class="alert alert-danger">Data siswa di kelas ini tidak ditemukan.</div>');
                redirect($redirect_upload);
                return;
            }

            $valid_kd_map = $this->get_valid_kd_map((int) $detil_mp['id_mapel'], (int) $detil_mp['tingkat'], $this->d['semester']);
            $highest_row = (int) $_sheet->getHighestDataRow();
            $highest_col_idx = PHPExcel_Cell::columnIndexFromString($_sheet->getHighestDataColumn()) - 1;

            // Detect layout directly from the sheet's "h-{id_kd}" markers so KD changes in DB never shift columns.
            $layout = $this->detect_excel_layout($_sheet, $highest_row, $highest_col_idx);
            if ($layout === null) {
                $this->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">Struktur template Excel tidak dikenali (kolom kode KD tersembunyi tidak ditemukan). Silakan unduh ulang template dari halaman ini.</div>'
                );
                redirect($redirect_upload);
                return;
            }

            $id_siswa_col = $layout['id_siswa_col'];
            $kd_col_pairs = $layout['kd_col_pairs']; // [score_col_idx => marker_col_idx]

            $rows_to_save = array();
            $skipped_cells = 0;

            for ($b = 8; $b <= $highest_row; $b++) {
                $raw_student_id = $this->read_cell_text($_sheet, $this->col_letter($id_siswa_col) . $b);
                if ($raw_student_id === '' || !is_numeric($raw_student_id)) {
                    continue;
                }
                $id_siswa = (int) round((float) $raw_student_id);
                if (!isset($allowed_students[$id_siswa])) {
                    continue;
                }

                foreach ($kd_col_pairs as $score_col => $marker_col) {
                    $marker = $this->read_cell_text($_sheet, $this->col_letter($marker_col) . $b);
                    if (!preg_match('/^h-(\d+)$/', $marker, $m)) {
                        continue;
                    }
                    $id_mapel_kd = (int) $m[1];
                    if ($id_mapel_kd <= 0 || !isset($valid_kd_map[$id_mapel_kd])) {
                        $skipped_cells++;
                        continue;
                    }

                    $raw_val = $this->read_cell_text($_sheet, $this->col_letter($score_col) . $b);
                    // Skip blank cells so partial uploads do not wipe existing scores or write 0.
                    if ($raw_val === '') {
                        continue;
                    }
                    if (!is_numeric($raw_val)) {
                        $skipped_cells++;
                        continue;
                    }

                    $nilai = (int) round((float) $raw_val);
                    $rows_to_save[] = array(
                        'id_siswa' => $id_siswa,
                        'id_mapel_kd' => $id_mapel_kd,
                        'nilai' => $nilai,
                    );
                }
            }

            if (empty($rows_to_save)) {
                $this->session->set_flashdata(
                    'k',
                    '<div class="alert alert-warning">Tidak ada nilai valid yang ditemukan di file Excel. Tidak ada perubahan yang disimpan.</div>'
                );
                redirect($redirect_upload);
                return;
            }

            $tasm = $this->d['tasm'];
            $this->db->trans_begin();

            foreach ($rows_to_save as $item) {
                $ok = $this->upsert_nilai_harian(
                    $tasm,
                    $id_guru_mapel,
                    $item['id_mapel_kd'],
                    $item['id_siswa'],
                    $item['nilai']
                );
                if (!$ok) {
                    $this->db->trans_rollback();
                    $this->session->set_flashdata('k', '<div class="alert alert-danger">Gagal menyimpan nilai ke database. Tidak ada nilai yang berubah.</div>');
                    redirect($redirect_upload);
                    return;
                }
            }

            if ($this->db->trans_status() === false) {
                $this->db->trans_rollback();
                $this->session->set_flashdata('k', '<div class="alert alert-danger">Transaksi database gagal. Silakan coba upload ulang.</div>');
                redirect($redirect_upload);
                return;
            }

            $this->db->trans_commit();

            $msg = 'Berhasil mengunggah ' . count($rows_to_save) . ' entri nilai KD.';
            if ($skipped_cells > 0) {
                $msg .= ' (' . $skipped_cells . ' sel dilewati karena nilai tidak valid atau KD sudah tidak terdaftar.)';
            }
            $this->session->set_flashdata('k', '<div class="alert alert-success">' . $msg . '</div>');
            redirect('n_preschool/index/' . $id_guru_mapel);
        } catch (Throwable $e) {
            log_message('error', 'N_preschool import_nilai error: ' . $e->getMessage());
            $this->session->set_flashdata(
                'k',
                '<div class="alert alert-danger">Gagal membaca file Excel: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'
            );
            redirect($redirect_upload);
        } finally {
            @unlink($tmp);
        }
    }

    public function ambil_siswa($kelas, $id_kd = 0, $jenis = 'h', $id_gm_param = 0)
    {
        if (!$this->ready) {
            return;
        }

        $kelas = (int) $kelas;
        $id_kd = (int) $id_kd;
        $jenis = (string) $jenis;
        $id_guru_mapel = (int) $id_gm_param;
        if ($id_guru_mapel <= 0) {
            $id_guru_mapel = (int) $this->session->userdata('id_guru_mapel');
        }

        $detil_mp = $this->get_detil_mp_by_id($id_guru_mapel);
        if (empty($detil_mp) || (int) $detil_mp['id_kelas'] !== $kelas) {
            j(array('status' => 'gagal', 'data' => array(), 'message' => 'Data mapel atau kelas tidak valid.'));
            return;
        }

        if ($jenis === 'h') {
            $ambil_nilai = $this->db->query(
                "SELECT m_siswa.id AS ids, m_siswa.nama, IFNULL(t_nilai.nilai, 0) AS nilai, t_kelas_siswa.id_kelas
                 FROM t_kelas_siswa
                 INNER JOIN m_siswa ON m_siswa.id = t_kelas_siswa.id_siswa
                 LEFT JOIN t_nilai ON m_siswa.id = t_nilai.id_siswa
                    AND t_nilai.jenis = 'h'
                    AND t_nilai.id_guru_mapel = ?
                    AND t_nilai.id_mapel_kd = ?
                    AND t_nilai.tasm = ?
                 WHERE t_kelas_siswa.id_kelas = ?
                   AND t_kelas_siswa.ta = ?
                 ORDER BY m_siswa.nama ASC",
                array($id_guru_mapel, $id_kd, $this->d['tasm'], $kelas, $this->d['tahun'])
            )->result_array();
        } else if ($jenis === 'c') {
            $ambil_nilai = $this->db->query(
                "SELECT m_siswa.id AS ids, m_siswa.nama,
                        IFNULL(t_nilai.catatan, '') AS nilai,
                        IFNULL(t_nilai.catatan_mid, '') AS nilai_mid
                 FROM t_kelas_siswa
                 INNER JOIN m_siswa ON m_siswa.id = t_kelas_siswa.id_siswa
                 LEFT JOIN t_nilai ON m_siswa.id = t_nilai.id_siswa
                    AND t_nilai.jenis = 'c'
                    AND t_nilai.id_guru_mapel = ?
                    AND t_nilai.tasm = ?
                 WHERE t_kelas_siswa.id_kelas = ?
                   AND t_kelas_siswa.ta = ?
                 ORDER BY m_siswa.nama ASC",
                array($id_guru_mapel, $this->d['tasm'], $kelas, $this->d['tahun'])
            )->result_array();
        } else {
            $ambil_nilai = $this->db->query(
                "SELECT m_siswa.id AS ids, m_siswa.nama, IFNULL(t_nilai.nilai, 0) AS nilai
                 FROM t_kelas_siswa
                 INNER JOIN m_siswa ON m_siswa.id = t_kelas_siswa.id_siswa
                 LEFT JOIN t_nilai ON m_siswa.id = t_nilai.id_siswa
                    AND t_nilai.jenis = ?
                    AND t_nilai.id_guru_mapel = ?
                    AND t_nilai.tasm = ?
                 WHERE t_kelas_siswa.id_kelas = ?
                   AND t_kelas_siswa.ta = ?
                 ORDER BY m_siswa.nama ASC",
                array($jenis, $id_guru_mapel, $this->d['tasm'], $kelas, $this->d['tahun'])
            )->result_array();
        }

        $d['sik_endi'] = empty($ambil_nilai) ? 'belum ada' : 'sudah ada';
        $d['id_guru_mapel'] = $id_guru_mapel;
        $d['status'] = 'ok';
        $d['data'] = $ambil_nilai;
        j($d);
    }

    public function simpan_nilai()
    {
        if (!$this->ready) {
            return;
        }

        $p = $this->input->post();
        if (empty($p) || empty($p['nilai']) || !is_array($p['nilai']) || empty($p['id_siswa']) || !is_array($p['id_siswa'])) {
            j(array('status' => 'gagal', 'data' => 'Data nilai tidak lengkap.'));
            return;
        }

        $id_guru_mapel = isset($p['id_guru_mapel']) ? (int) $p['id_guru_mapel'] : 0;
        $id_mapel_kd = isset($p['id_mapel_kd']) ? (int) $p['id_mapel_kd'] : 0;
        $jenis = isset($p['jenis']) ? trim((string) $p['jenis']) : '';

        if (!in_array($jenis, array('h', 't', 'a', 'c'), true)) {
            j(array('status' => 'gagal', 'data' => 'Jenis penilaian tidak valid. Silakan pilih ulang KD di sebelah atas.'));
            return;
        }

        $detil_mp = $this->get_detil_mp_by_id($id_guru_mapel);
        if (empty($detil_mp)) {
            j(array('status' => 'gagal', 'data' => 'Data mapel guru tidak ditemukan atau bukan wewenang akun Anda.'));
            return;
        }

        if ($jenis === 'h') {
            $valid_kd = $this->get_valid_kd_map((int) $detil_mp['id_mapel'], (int) $detil_mp['tingkat'], $this->d['semester']);
            if ($id_mapel_kd <= 0 || !isset($valid_kd[$id_mapel_kd])) {
                j(array('status' => 'gagal', 'data' => 'KD tidak valid untuk mata pelajaran ini.'));
                return;
            }
        }

        $allowed_students = $this->get_class_student_map((int) $detil_mp['id_kelas'], $this->d['tahun']);
        $tasm = $this->d['tasm'];
        $saved = 0;

        $this->db->trans_begin();

        foreach ($p['nilai'] as $idx => $s) {
            if (!isset($p['id_siswa'][$idx])) {
                continue;
            }
            $id_siswa = (int) $p['id_siswa'][$idx];
            if (!isset($allowed_students[$id_siswa])) {
                continue;
            }

            if ($jenis === 'c') {
                $catatan = trim((string) $s);
                $catatan_mid = isset($p['nilai_mid'][$idx]) ? trim((string) $p['nilai_mid'][$idx]) : '';
                $cek = $this->db->query(
                    "SELECT id FROM t_nilai WHERE id_guru_mapel = ? AND id_mapel_kd = ? AND id_siswa = ? AND jenis = ? AND tasm = ?",
                    array($id_guru_mapel, $id_mapel_kd, $id_siswa, $jenis, $tasm)
                )->num_rows();

                if ($cek > 0) {
                    $ok = $this->db->query(
                        "UPDATE t_nilai SET catatan = ?, catatan_mid = ?
                         WHERE id_guru_mapel = ? AND id_mapel_kd = ? AND id_siswa = ? AND jenis = ? AND tasm = ?",
                        array($catatan, $catatan_mid, $id_guru_mapel, $id_mapel_kd, $id_siswa, $jenis, $tasm)
                    );
                } else {
                    $ok = $this->db->insert('t_nilai', array(
                        'tasm' => $tasm,
                        'jenis' => $jenis,
                        'id_guru_mapel' => $id_guru_mapel,
                        'id_mapel_kd' => $id_mapel_kd,
                        'id_siswa' => $id_siswa,
                        'nilai' => 0,
                        'catatan' => $catatan,
                        'catatan_mid' => $catatan_mid,
                    ));
                }
            } else {
                $nilai_int = is_numeric($s) ? (int) round((float) $s) : 0;
                $ok = $this->upsert_nilai_harian($tasm, $id_guru_mapel, $id_mapel_kd, $id_siswa, $nilai_int, $jenis);
            }

            if (!$ok) {
                $this->db->trans_rollback();
                j(array('status' => 'gagal', 'data' => 'Gagal menyimpan nilai ke database. Silakan coba lagi.'));
                return;
            }
            $saved++;
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            j(array('status' => 'gagal', 'data' => 'Transaksi penyimpanan gagal.'));
            return;
        }

        $this->db->trans_commit();
        j(array('status' => 'ok', 'data' => $saved . ' Data berhasil disimpan'));
    }

    public function hapus($id)
    {
        if (!$this->ready) {
            return;
        }
        $id = (int) $id;
        if ($this->d['admlevel'] !== 'admin') {
            j(array('status' => 'gagal', 'data' => 'Akses ditolak.'));
            return;
        }
        $this->db->where('id', $id)->delete('t_guru_mapel');
        j(array('status' => 'ok', 'data' => 'Data berhasil dihapus'));
    }

    public function index($id)
    {
        if (!$this->ready) {
            return;
        }

        $id = (int) $id;
        $detil_mp = $this->get_detil_mp_by_id($id);
        if (empty($detil_mp)) {
            $this->session->set_flashdata('k', '<div class="alert alert-danger">Data mata pelajaran tidak ditemukan atau bukan wewenang akun Anda.</div>');
            redirect('view_mapel');
            return;
        }

        $this->d['detil_mp'] = $detil_mp;
        $this->d['list_kd'] = $this->get_kd_list($detil_mp['id_mapel'], $detil_mp['tingkat'], $this->d['semester']);
        $this->d['id_guru_mapel'] = $id;
        $this->session->set_userdata('id_guru_mapel', $id);

        $this->d['p'] = 'list';
        $this->load->view('template_utama', $this->d);
    }

    public function list_kd($id)
    {
        if (!$this->ready) {
            return;
        }

        $detil_mp = $this->get_detil_mp_by_id((int) $id);
        if (empty($detil_mp)) {
            j(array());
            return;
        }

        $list_kd = $this->get_kd_list($detil_mp['id_mapel'], $detil_mp['tingkat'], $this->d['semester']);
        j($list_kd);
    }

    private function upsert_nilai_harian($tasm, $id_guru_mapel, $id_mapel_kd, $id_siswa, $nilai, $jenis = 'h')
    {
        $cek = $this->db->query(
            "SELECT id FROM t_nilai WHERE tasm = ? AND jenis = ? AND id_guru_mapel = ? AND id_mapel_kd = ? AND id_siswa = ? LIMIT 1",
            array($tasm, $jenis, (int) $id_guru_mapel, (int) $id_mapel_kd, (int) $id_siswa)
        )->num_rows();

        if ($cek > 0) {
            return (bool) $this->db->query(
                "UPDATE t_nilai SET nilai = ?
                 WHERE tasm = ? AND jenis = ? AND id_guru_mapel = ? AND id_mapel_kd = ? AND id_siswa = ?",
                array((int) $nilai, $tasm, $jenis, (int) $id_guru_mapel, (int) $id_mapel_kd, (int) $id_siswa)
            );
        }

        return (bool) $this->db->insert('t_nilai', array(
            'tasm' => $tasm,
            'jenis' => $jenis,
            'id_guru_mapel' => (int) $id_guru_mapel,
            'id_mapel_kd' => (int) $id_mapel_kd,
            'id_siswa' => (int) $id_siswa,
            'nilai' => (int) $nilai,
            'catatan' => '',
            'catatan_mid' => '',
        ));
    }

    private function get_class_student_map($id_kelas, $tahun)
    {
        $rows = $this->db->query(
            "SELECT id_siswa FROM t_kelas_siswa WHERE id_kelas = ? AND ta = ?",
            array((int) $id_kelas, (string) $tahun)
        )->result_array();
        $map = array();
        foreach ($rows as $r) {
            $map[(int) $r['id_siswa']] = true;
        }
        return $map;
    }

    private function get_valid_kd_map($id_mapel, $tingkat, $semester)
    {
        $rows = $this->get_kd_list($id_mapel, $tingkat, $semester);
        $map = array();
        foreach ($rows as $r) {
            $map[(int) $r['id']] = true;
        }
        return $map;
    }

    /**
     * Find the id_siswa column and pairs of [score_col => marker_col] from row 8..N "h-{id}" markers.
     */
    private function detect_excel_layout($sheet, $highest_row, $highest_col_idx)
    {
        $max_scan_row = min($highest_row, 30);
        for ($r = 8; $r <= $max_scan_row; $r++) {
            $marker_cols = array();
            for ($c = 2; $c <= $highest_col_idx; $c++) {
                $val = $this->read_cell_text($sheet, $this->col_letter($c) . $r);
                if (preg_match('/^h-\d+$/', $val)) {
                    $marker_cols[] = $c;
                }
            }
            if (!empty($marker_cols)) {
                $first_marker = $marker_cols[0];
                $id_siswa_col = $first_marker - 1;
                $num_kd = count($marker_cols);
                if ($id_siswa_col >= 2 + $num_kd) {
                    $pairs = array();
                    for ($idx = 0; $idx < $num_kd; $idx++) {
                        $pairs[2 + $idx] = $marker_cols[$idx];
                    }
                    return array(
                        'id_siswa_col' => $id_siswa_col,
                        'kd_col_pairs' => $pairs,
                    );
                }
            }
        }
        return null;
    }

    private function col_letter($index)
    {
        if (isset($this->kolom_xl[$index])) {
            return $this->kolom_xl[$index];
        }
        return PHPExcel_Cell::stringFromColumnIndex($index);
    }

    private function read_cell_text($sheet, $coordinate)
    {
        $val = $sheet->getCell($coordinate)->getCalculatedValue();
        if ($val instanceof PHPExcel_RichText) {
            $val = $val->getPlainText();
        }
        return trim((string) $val);
    }
}
