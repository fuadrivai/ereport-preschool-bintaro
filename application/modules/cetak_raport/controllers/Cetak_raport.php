<?php
/*
-- ---------------------------------------------------------------
-- MYRAPORT K13
-- CREATED BY : NGODING PINTAR
-- COPYRIGHT  : Copyright (c) 2019 - 2020, (youtube.com/ngodingpintar)
-- CREATED ON : 2019-11-26
-- UPDATED ON : 2020-02-10
-- ---------------------------------------------------------------
*/
defined('BASEPATH') or exit('No direct script access allowed');

class Cetak_raport extends CI_Controller
{
// === CONFIG ===
    // Cache lives on DO volume but is bind-mounted into webroot:
    // mount --bind /mnt/volume_sgp1_02/document/rapor_cache/bintaro/primary \
    //              /www/wwwroot/report.mhis.link/bintaro/primary/storage_cache
    private $CACHE_BASE = '/mnt/volume_sgp1_02/document/rapor_cache/bintaro/preschool/';

    // Use a long random string and keep it secret
    private $SECRET = 'sss';

    // Path to Html2Pdf autoload (relative to FCPATH)
    private $HTML2PDF_AUTOLOAD = 'aset/html2pdf/autoload.php';
    function __construct()
    {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');

        $this->d['admlevel'] = $this->session->userdata($this->sespre . 'level');
        $this->d['admkonid'] = $this->session->userdata($this->sespre . 'konid');
        $this->d['url'] = "cetak_raport";

        $get_tasm = $this->db->query("SELECT tahun, nama_kepsek, nip_kepsek, tgl_raport FROM tahun WHERE aktif = 'Y'")->row_array();
        $this->d['tasm'] = $get_tasm['tahun'];
        $this->d['ta'] = substr($get_tasm['tahun'], 0, 4);

        $this->d['wk'] = $this->session->userdata('app_rapot_walikelas');
        $this->load->model('stakeholder_survey/Stakeholder_survey_model', 'stakeholder_survey');
    }

    private function enforce_stakeholder_survey($student_id, $tahun_code, $report_type)
    {
        if ($this->session->userdata($this->sespre . 'level') !== 'siswa') {
            return;
        }

        $student_id = (int) $student_id;
        $account_id = (int) $this->session->userdata($this->sespre . 'id');
        $session_student_id = (int) $this->session->userdata($this->sespre . 'konid');
        $account = $account_id > 0
            ? $this->db->where('id', $account_id)->where('level', 'siswa')->where('konid', (string) $session_student_id)
                ->where('aktif', 'Y')->get('m_admin')->row_array()
            : null;
        if (
            $this->session->userdata($this->sespre . 'valid') !== true
            || !$account
            || $account['username'] !== $this->session->userdata($this->sespre . 'user')
            || $session_student_id !== $student_id
        ) {
            show_error('You do not have access to this student report.', 403);
            return;
        }

        if (!$this->db->table_exists('stakeholder_surveys')) {
            return;
        }

        $tahun = $this->db->where('tahun', (string) $tahun_code)->get('tahun')->row_array();
        if (!$tahun) {
            return;
        }
        $survey = $this->stakeholder_survey->get_survey((int) $tahun['id'], $report_type);
        if (!$survey || !$this->stakeholder_survey->is_open($survey)) {
            return;
        }
        if ($this->stakeholder_survey->is_completed((int) $survey['id'], $student_id)) {
            return;
        }

        $this->session->set_userdata('stakeholder_survey_redirect', current_url());
        redirect('stakeholder_survey/form/' . (int) $survey['id'] . '/' . $report_type . '/' . $student_id);
        exit;
    }

    public function sampul1($id_siswa)
    {
        $d['ds'] = $this->db->query("SELECT nama, nis, nisn FROM m_siswa WHERE id = '$id_siswa'")->row_array();

        $this->load->view('cetak_sampul1', $d);

    }

    public function sampul2($id_siswa)
    {
        $d = null;

        $this->load->view('cetak_sampul2', $d);
    }

    public function sampul4($id_siswa)
    {
        $d['ds'] = $this->db->query("SELECT * FROM m_siswa WHERE id = '$id_siswa'")->row_array();
        $d['da'] = $this->db->query("SELECT * FROM tahun WHERE aktif = 'Y'")->row_array();

        $this->load->view('cetak_sampul4', $d);

    }

    public function prestasi_catatan($id_siswa, $tasm)
    {
        //$tasm = substr($tasm, 0, 4);
        $q_prestasi = $this->db->query("SELECT 
                                    a.*
                                    FROM t_prestasi a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();

        //echo $this->db->last_query();
        //exit;


        $q_catatan = $this->db->query("SELECT 
                                    a.*
                                    FROM t_naikkelas a 
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->row_array();

        // echo $this->db->last_query();
        // exit;`

        $d['prestasi'] = $q_prestasi;
        $d['catatan'] = $q_catatan;

        $this->load->view('cetak_prestasi', $d);
    }

    public function cetak($id_siswa, $tasm)
    {
        if ($this->session->userdata($this->sespre . 'valid') !== true
            || !$this->session->userdata($this->sespre . 'user')) {
            redirect('login');
            return;
        }

        if (!ctype_digit((string) $id_siswa) || (int) $id_siswa < 1) {
            show_error('Invalid student ID.', 400);
            return;
        }
        $tasm = (string) $tasm;
        if (preg_match('/^[0-9]{4}$/D', $tasm)) {
            $periods = $this->db->where_in('tahun', array($tasm . '1', $tasm . '2'))
                ->get('tahun')->result_array();
            if (count($periods) === 1) {
                redirect('cetak_raport/cetak/' . (int) $id_siswa . '/' . $periods[0]['tahun']);
                return;
            }
            show_error('Tahun laporan harus menyertakan semester. Pilih kembali laporan di halaman Report Card.', 400);
            return;
        }
        if (!preg_match('/^[0-9]{4}[12]$/D', $tasm)
            || !$this->db->where('tahun', $tasm)->get('tahun')->row_array()) {
            show_error('Periode laporan tidak valid. Pilih kembali laporan di halaman Report Card.', 400);
            return;
        }

        $this->enforce_stakeholder_survey($id_siswa, $tasm, 'FINAL');
        ob_start();
        error_reporting(E_ERROR | E_PARSE); // Report only errors and parse errors, but not warnings
        $d = array();


        $d['semester'] = substr($tasm, 4, 1);
        $d['ta'] = (substr($tasm, 0, 4)) . "/" . (substr($tasm, 0, 4) + 1);

        $siswa = $this->db->query("SELECT 
                                    a.nama, a.nis, a.nisn, c.tingkat, c.id idkelas
                                    FROM m_siswa a
                                    LEFT JOIN t_kelas_siswa b ON a.id = b.id_siswa
                                    LEFT JOIN m_kelas c ON b.id_kelas = c.id
                                    WHERE a.id = $id_siswa AND b.ta = '" . $d['ta'] . "'")->row_array();

        $d['det_siswa'] = $siswa;

        $d['wali_kelas'] = $this->db->query("SELECT 
                                a.*, b.nama nmguru, b.nip, 
                                c.tingkat, c.nama nmkelas
                                FROM t_walikelas a 
                                INNER JOIN m_guru b ON a.id_guru = b.id 
                                INNER JOIN m_kelas c ON a.id_kelas = c.id
                                WHERE a.id_kelas = '" . $d['det_siswa']['idkelas'] . "' AND a.tasm = '" . $this->d['ta'] . "'")->row_array();

        // Start NILAI PENGETAHUAN //
        $ambil_np = $this->db->query("SELECT 
                                    c.id idmapel, c.kkm, c.lang, a.tasm, c.kd_singkat, a.jenis, a.catatan, if(a.jenis='h',CONCAT(a.nilai,'//',d.nama_kd),a.nilai) nilai
                                    FROM t_nilai a
                                    INNER JOIN t_guru_mapel b ON a.id_guru_mapel = b.id
                                    INNER JOIN m_mapel c ON b.id_mapel = c.id
                                    INNER JOIN t_mapel_kd d ON a.id_mapel_kd = d.id
                                    WHERE a.id_siswa = $id_siswa
                                    AND a.tasm = '" . $tasm . "'
                                    AND a.nilai != 0")->result_array();


        $ambil_np_submp = $this->db->query("SELECT 
                                    b.id_mapel, c.kd_singkat
                                    FROM t_nilai a
                                    INNER JOIN t_guru_mapel b ON a.id_guru_mapel = b.id
                                    INNER JOIN m_mapel c ON b.id_mapel = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.tasm = '" . $tasm . "'
                                    GROUP BY b.id_mapel")->result_array();

        $array1 = array();

        foreach ($ambil_np_submp as $a1) {
            $array1[$a1['id_mapel']] = array();
        }
        $array_kkm = array();
        foreach ($ambil_np as $a2) {
            $idx = $a2['idmapel'];
            $kkmx = $a2['kkm'];
            $array_kkm[] = $kkmx;
            $lang_mapel = $a2['lang'];

            //$pc_nilai = explode("//", $a2['nilai']);

            if ($a2['jenis'] == "h") {
                $array1[$idx]['h'][] = $a2['nilai'];
            } else if ($a2['jenis'] == "t") {
                $array1[$idx]['t'] = $a2['nilai'];
            } else if ($a2['jenis'] == "a") {
                $array1[$idx]['a'] = $a2['nilai'];
            } else if ($a2['jenis'] == "c") {
                $array1[$idx]['c'] = $a2['catatan'];
            }
        }


        $kkm = array_unique($array_kkm);
        $d['kkm'] = '';
        foreach ($kkm as $kkmm) {
            $rentang = round(((100 - $kkmm) / 3), 0);
            $d['kkm'] .= '
            <tr>
                <td colspan="2">' . $kkmm . '</td>
                <td colspan="2">0 - ' . ($kkmm - 1) . '</td>
                <td colspan="2">' . $kkmm . ' - ' . ($kkmm + $rentang) . '</td>
                <td colspan="2">' . ($kkmm + ($rentang * 1) + 1) . ' - ' . ($kkmm + ($rentang * 2)) . '</td>
                <td colspan="2">' . ($kkmm + ($rentang * 2) + 1) . ' - 100</td>
            </tr>';
            $d['kkm'] = $d['kkm'];
        }
        //echo var_dump($array1);

        $bobot_h = $this->config->item('pnp_h');
        $bobot_t = $this->config->item('pnp_t');
        $bobot_a = $this->config->item('pnp_a');

        $jml_bobot = $bobot_h + $bobot_t + $bobot_a;

        //MULAI HITUNG..
        $nilai_pengetahuan = array();
        foreach ($array1 as $k => $v) {

            $jumlah_h = !empty($array1[$k]['h']) ? sizeof($array1[$k]['h']) : 0;
            $jumlah_n_h = 0;

            $desk = array();

            if (!empty($array1[$k]['h'])) {
                $arrayh = max($array1[$k]['h']);
                $arrayhmin = min($array1[$k]['h']);
                $pc_nilai_hmin = explode("//", $arrayhmin);
                $pc_nilai_h = explode("//", $arrayh);
                $_desk = nilai_pre($kkmx, $pc_nilai_h[0], $lang_mapel);
                $do = do_lang($kkmx, $pc_nilai_h[0]);
                if ($lang_mapel == "eng") {

                    $_desk1 = 'However, you ' . $do . ' continue to develop your comprehension on how to';
                    $desk[$_desk][] = "on how to " . $pc_nilai_h[1];
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                } else {
                    $_desk1 = 'Akan tetapi, kamu harus tetap belajar dan banyak latihan di rumah untuk';
                    $desk[$pc_nilai_h[1]][] = "dengan " . $_desk;
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                }
                foreach ($array1[$k]['h'] as $j) {
                    $pc_nilai_h = explode("//", $j);
                    $jumlah_n_h += $pc_nilai_h[0];
                }
            } else {
                //biar ndak division by zero
                $jumlah_n_h = 1;
                $jumlah_h = 1;
            }
            $txt_desk = array();
            foreach ($desk as $r => $s) {
                $txt_desk[] = $r . " " . implode(", ", $s);
            }

            $__tengah = empty($array1[$k]['t']) ? 0 : $array1[$k]['t'];
            $__akhir = empty($array1[$k]['a']) ? 0 : $array1[$k]['a'];

            $_np = round(((($bobot_h / $jml_bobot) * ($jumlah_n_h / $jumlah_h)) +
                (($bobot_t / $jml_bobot) * $__tengah) +
                (($bobot_a / $jml_bobot) * $__akhir)), 0);

            $nilai_pengetahuan[$k]['nilai'] = number_format($_np);
            $nilai_pengetahuan[$k]['predikat'] = nilai_huruf($kkmx, $_np);
            if ($lang_mapel == 'eng') {
                $nilai_pengetahuan[$k]['desk'] = empty($array1[$k]['c']) ? 'You did ' . str_replace('; ', '. ', implode("; ", $txt_desk)) : $array1[$k]['c'];
            } else {
                $nilai_pengetahuan[$k]['desk'] = empty($array1[$k]['c']) ? 'Kamu telah ' . str_replace('; ', '. ', implode("; ", $txt_desk)) : $array1[$k]['c'];
            }

        }
        //echo j($nilai_pengetahuan);
        $d['nilai_pengetahuan'] = $nilai_pengetahuan;
        // END Nilai PENGETAHUAN

        // Start NILAI KETRAMPILAN //
        //ambil nilai untuk siswa ybs
        $ambil_nk = $this->db->query("SELECT 
                                    c.id idmapel, c.kkm, a.tasm, c.kd_singkat, a.jenis, if(a.jenis='h',CONCAT(a.nilai,'//',d.nama_kd),a.nilai) nilai
                                    FROM t_nilai_ket a
                                    INNER JOIN t_guru_mapel b ON a.id_guru_mapel = b.id
                                    INNER JOIN m_mapel c ON b.id_mapel = c.id
                                    INNER JOIN t_mapel_kd d ON a.id_mapel_kd = d.id
                                    WHERE a.id_siswa = $id_siswa
                                    AND a.tasm = '" . $tasm . "'")->result_array();

        //echo var_dump($ambil_nk);
        //ambil id mapel, kode singkat
        $ambil_nk_submk = $this->db->query("SELECT 
                                    b.id_mapel, c.kd_singkat
                                    FROM t_nilai_ket a
                                    INNER JOIN t_guru_mapel b ON a.id_guru_mapel = b.id
                                    INNER JOIN m_mapel c ON b.id_mapel = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.tasm = '" . $tasm . "'
                                    GROUP BY b.id_mapel")->result_array();
        //echo j($ambil_nk_submk);

        $array2 = array();

        foreach ($ambil_nk_submk as $a11) {
            $array2[$a11['id_mapel']] = array();
        }

        //echo j($ambil_nk);

        foreach ($ambil_nk as $a22) {
            $idx = $a22['idmapel'];
            //$pc_nilai = explode("//", $a2['nilai']);
            if ($a22['jenis'] == "h") {
                $array2[$idx]['h'][] = $a22['nilai'];
            } else if ($a22['jenis'] == "p") {
                $array2[$idx]['p'] = $a22['nilai'];
            } else if ($a22['jenis'] == "t") {
                $array2[$idx]['t'] = $a22['nilai'];
            } else if ($a22['jenis'] == "a") {
                $array2[$idx]['a'] = $a22['nilai'];
            }
        }

        //echo j($array2);
        $bobot_h = $this->config->item('pnk_h');
        $bobot_t = $this->config->item('pnk_t');
        $bobot_a = $this->config->item('pnk_a');
        $bobot_p = $this->config->item('pnk_p');

        $jml_bobot = $bobot_h + $bobot_t + $bobot_a + $bobot_p;
        //MULAI HITUNG..

        $nilai_keterampilan = array();
        foreach ($array2 as $k => $v) {
            $jumlah_array_nilai = !empty($array2[$k]['h']) ? sizeof($array2[$k]['h']) : 0;
            $jumlah_nilai = 0;

            $desk = array();
            if (!empty($array2[$k]['h'])) {
                $arrayh = max($array2[$k]['h']);
                $arrayhmin = min($array2[$k]['h']);
                $pc_nilai_hmin = explode("//", $arrayhmin);
                $pc_nilai_h = explode("//", $arrayh);
                $_desk = nilai_pre($kkmx, $pc_nilai_h[0], $lang_mapel);
                $do = do_lang($kkmx, $pc_nilai_h[0]);
                if ($lang_mapel == "eng") {

                    $_desk1 = 'However, you ' . $do . ' continue to develop your comprehension on how to';
                    $desk[$_desk][] = "on how to " . $pc_nilai_h[1];
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                } else {
                    $_desk1 = 'Akan tetapi, kamu harus tetap belajar dan banyak latihan di rumah untuk';
                    $desk[$pc_nilai_h[1]][] = "dengan " . $_desk;
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                }
                foreach ($array2[$k]['h'] as $j) {
                    $pc_nilai_h = explode("//", $j);
                    $jumlah_nilai += $pc_nilai_h[0];
                }
            } else {
                //biar ndak division by zero
                $jumlah_array_nilai = 1;
                $jumlah_nilai = 1;
            }
            $txt_desk = array();
            foreach ($desk as $r => $s) {
                $txt_desk[] = $r . " " . implode(", ", $s);
            }
            $__tengah = empty($array2[$k]['t']) ? 0 : $array2[$k]['t'];
            $__akhir = empty($array2[$k]['a']) ? 0 : $array2[$k]['a'];
            $__praktik = empty($array2[$k]['p']) ? 0 : $array2[$k]['p'];
            $_nilai_keterampilan = round(((($bobot_h / $jml_bobot) * ($jumlah_nilai / $jumlah_array_nilai)) +
                (($bobot_t / $jml_bobot) * $__tengah) +
                (($bobot_a / $jml_bobot) * $__akhir) +
                (($bobot_p / $jml_bobot) * $__praktik)), 0);

            $nilai_keterampilan[$k]['nilai'] = number_format($_nilai_keterampilan);
            $nilai_keterampilan[$k]['predikat'] = nilai_huruf($kkmx, $_nilai_keterampilan);
            $nilai_keterampilan[$k]['desk'] = implode("; ", $txt_desk);
        }

        //echo j($nilai_keterampilan);
        $d['nilai_keterampilan'] = $nilai_keterampilan;

        //j($nilai_keterampilan);
        //exit;
        // END Nilai PENGETAHUAN

        //===========================================================================
        //       START NIlai Sikap SPIRITUAL
        //===========================================================================

        $q_nilai_sikap_sp = $this->db->query("SELECT selalu, mulai_meningkat FROM t_nilai_sikap_sp WHERE tasm = '" . $tasm . "' AND id_siswa = '" . $id_siswa . "'")->row_array();

        $q_kd_nilai_sikap_sp = $this->db->query("SELECT id, nama_kd FROM t_mapel_kd WHERE jenis = 'SSp'")->result_array();

        $list_kd_sp = array();
        foreach ($q_kd_nilai_sikap_sp as $k) {
            $list_kd_sp[$k['id']] = $k['nama_kd'];
        }

        //jika belum ada nilai sikap sp yang diinputkan
        if (!empty($q_nilai_sikap_sp['selalu'])) {
            $pc_selalu = explode("-", $q_nilai_sikap_sp['selalu']);
            $sll_1 = $pc_selalu[0];
            $sll_2 = $pc_selalu[1];
            $mngkt = $q_nilai_sikap_sp['mulai_meningkat'];

            $selalu1 = $list_kd_sp[$sll_1];
            $selalu2 = $list_kd_sp[$sll_2];
            $mulai_meningkat = $list_kd_sp[$mngkt];


            $nilai_sikap_spiritual = 'Ananda ' . $siswa['nama'] . ' Selalu melakukan sikap : ' . $selalu1 . ', ' . $selalu2 . ' dan Mulai meningkat pada sikap : ' . $mulai_meningkat;
        } else {
            $selalu1 = '';
            $selalu2 = '';
            $mulai_meningkat = '';

            $nilai_sikap_spiritual = 'Belum diinput';
        }


        $d['nilai_sikap_spiritual'] = $nilai_sikap_spiritual;
        //END NIlai Sikap SPIRITUAL

        //===========================================================================
        //              START NIlai Sikap SOSIAL
        //===========================================================================

        $q_nilai_sikap_so = $this->db->query("SELECT selalu, mulai_meningkat FROM t_nilai_sikap_so WHERE tasm = '" . $tasm . "' AND id_siswa = '" . $id_siswa . "'")->row_array();
        //echo $this->db->last_query();
        //exit;

        $q_kd_nilai_sikap_so = $this->db->query("SELECT id, nama_kd FROM t_mapel_kd WHERE jenis = 'SSo'")->result_array();

        $so_text_selalu = "";
        $so_mulai_meningkat = "";

        $list_kd_so = array();
        foreach ($q_kd_nilai_sikap_so as $k) {
            $list_kd_so[$k['id']] = $k['nama_kd'];
        }

        $so_pc_selalu = explode(",", $q_nilai_sikap_so['selalu']);
        $so_mulai_meningkat = $q_nilai_sikap_so['mulai_meningkat'];

        if ($so_pc_selalu[0] == "") {
            $nilai_sikap_sosial = 'Belum diinput';
        } else if ($so_pc_selalu[0] != "" && sizeof($so_pc_selalu) > 0) {
            $so_teks_selalu = array();

            //echo var_dump($q_nilai_sikap_so);

            for ($i = 0; $i < sizeof($so_pc_selalu); $i++) {
                $idx = $so_pc_selalu[$i];
                $so_teks_selalu[] = $list_kd_so[$idx];
            }

            $so_text_selalu = implode(", ", $so_teks_selalu);

            $so_mulai_meningkat = $list_kd_so[$so_mulai_meningkat];

            $nilai_sikap_sosial = 'Ananda ' . $siswa['nama'] . ' Selalu melakukan sikap : ' . $so_text_selalu . ' dan Mulai meningkat pada sikap : ' . $so_mulai_meningkat;
        } else {
            $nilai_sikap_sosial = 'Belum diinput';
        }


        $d['nilai_sikap_sosial'] = $nilai_sikap_sosial;

        //END NIlai Sikap SPIRITUAL

        //===========================================================================
        //              START NIlai Ekstrakurikuler
        //===========================================================================
        $q_nilai_ekstra = $this->db->query("SELECT 
                                            b.nama, a.nilai, a.desk
                                            FROM t_nilai_ekstra a
                                            INNER JOIN m_ekstra b ON a.id_ekstra = b.id
                                            WHERE a.id_siswa = $id_siswa AND a.desk != '-' AND a.tasm = '" . $tasm . "'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_ekstra'] = $q_nilai_ekstra;

        //===========================================================================
        //              START NIlai Prestasi
        //===========================================================================
        $q_prestasi = $this->db->query("SELECT 
                                    a.*
                                    FROM t_prestasi a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['prestasi'] = $q_prestasi;
        //===========================================================================
        //              START NIlai Kl-1
        //===========================================================================
        $q_kl1 = $this->db->query("SELECT 
                                    a.*
                                    FROM t_catatan_kl1 a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_kl1'] = $q_kl1;
        //===========================================================================
        //              START NIlai Kl-2
        //===========================================================================
        $q_kl2 = $this->db->query("SELECT 
                                    a.*
                                    FROM t_catatan_kl2 a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_kl2'] = $q_kl2;
        //===========================================================================
        //              START NIlai Absensi
        //===========================================================================
        $q_nilai_absensi = $this->db->query("SELECT 
                                            s, i, a
                                            FROM t_nilai_absensi
                                            WHERE id_siswa = $id_siswa AND tasm = '" . $tasm . "'")->row_array();

        $d['nilai_absensi'] = $q_nilai_absensi;

        $d['nilai_utama'] = '';
        $d['nna'] = '';
        $d['ta_catatan_nna_final'] = '';
        $d['sek'] = '';
        $d['ta_catatan_sek_final'] = '';
        $d['fimo'] = '';
        $d['ta_catatan_fimo_final'] = '';
        $d['kog'] = '';
        $d['ta_catatan_kog_final'] = '';
        $d['bi'] = '';
        $d['ta_catatan_bi_final'] = '';
        $d['nilai_keterampilan'] = '';

        $kelompok = array("A", "B");

        //foreach ($kelompok as $k) {
        //$q_mapel = $this->db->query("SELECT * FROM m_mapel WHERE kelompok = '$k'")->result_array();


        $arr_huruf = array("a", "b", "c", "d", "e");
        $no = 0;
        $noket = 0;
        
        //no NNA
        $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_mapel a
                                        INNER JOIN t_guru_mapel b ON a.id = b.id_mapel
                                        INNER JOIN m_guru c ON b.id_guru = c.id
             WHERE kelompok = 'NNA' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $d['det_siswa']['idkelas'] . "' AND b.tasm= '" . $tasm . "' ORDER BY kkm ASC")->result_array();
        
        foreach ($q_mapel as $i => $m) {
            
            $kkmx = $m['kkm'];

            $idx = $m['id'];
            $d['nna'] .= '<tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            foreach ($array1[$idx]['h'] as $aspect) {
                $aspect_array = explode("//", $aspect);
                $d['nna'] .= '<tr>
                    <td colspan="2" style="font-family:freeserif;padding: 15px 10px;width:200px">' . $aspect_array[1] . '</td>';
                if ($aspect_array[0] == 1) {
                    $d['nna'] .= '
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 2) {
                    $d['nna'] .= '
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 3){
                    $d['nna'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            </tr>';
                }else{
                    $d['nna'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            </tr>';
                }

            }

        }
        $q_catatan_nna_final = $this->db->query("SELECT 
                                a.*
                                FROM t_catatan_nna_final a 
                                WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm' ORDER BY a.id DESC LIMIT 1")->row_array();
        $d['ta_catatan_nna_final'] .= str_replace("\n", "<br>", $q_catatan_nna_final['catatan_final'] ?? '');
        //no SEK
        $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_mapel a
                                        INNER JOIN t_guru_mapel b ON a.id = b.id_mapel
                                        INNER JOIN m_guru c ON b.id_guru = c.id
             WHERE kelompok = 'SEK' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $d['det_siswa']['idkelas'] . "' AND b.tasm= '" . $tasm . "' ORDER BY kkm ASC")->result_array();
        
        foreach ($q_mapel as $i => $m) {
            
            $kkmx = $m['kkm'];

            $idx = $m['id'];
            $d['sek'] .= '<tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            foreach ($array1[$idx]['h'] as $aspect) {
                $aspect_array = explode("//", $aspect);
                $d['sek'] .= '<tr>
                    <td colspan="2" style="padding: 15px 10px;width:200px">' . $aspect_array[1] . '</td>';
                if ($aspect_array[0] == 1) {
                    $d['sek'] .= '
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 2) {
                    $d['sek'] .= '
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 3){
                    $d['sek'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            </tr>';
                }else{
                    $d['sek'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            </tr>';
                }

            }

        }
        $q_catatan_sek_final = $this->db->query("SELECT 
                                a.*
                                FROM t_catatan_sek_final a 
                                WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm' ORDER BY a.id DESC LIMIT 1")->row_array();
        $d['ta_catatan_sek_final'] .= str_replace("\n", "<br>", $q_catatan_sek_final['catatan_final'] ?? '');
        //no FIMO
        $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_mapel a
                                        INNER JOIN t_guru_mapel b ON a.id = b.id_mapel
                                        INNER JOIN m_guru c ON b.id_guru = c.id
             WHERE kelompok = 'FIMO' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $d['det_siswa']['idkelas'] . "' AND b.tasm= '" . $tasm . "' ORDER BY kkm ASC")->result_array();
        
        foreach ($q_mapel as $i => $m) {
            
            $kkmx = $m['kkm'];

            $idx = $m['id'];
            $d['fimo'] .= '<tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            foreach ($array1[$idx]['h'] as $aspect) {
                $aspect_array = explode("//", $aspect);
                $d['fimo'] .= '<tr>
                    <td colspan="2" style="padding: 15px 10px;width:200px">' . $aspect_array[1] . '</td>';
                if ($aspect_array[0] == 1) {
                    $d['fimo'] .= '
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 2) {
                    $d['fimo'] .= '
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 3){
                    $d['fimo'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            </tr>';
                }else{
                    $d['fimo'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            </tr>';
                }

            }

        }
        $q_catatan_fimo_final = $this->db->query("SELECT 
                                a.*
                                FROM t_catatan_fimo_final a 
                                WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm' ORDER BY a.id DESC LIMIT 1")->row_array();
        $d['ta_catatan_fimo_final'] .= str_replace("\n", "<br>", $q_catatan_fimo_final['catatan_final'] ?? '');
        //no KOG
        $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_mapel a
                                        INNER JOIN t_guru_mapel b ON a.id = b.id_mapel
                                        INNER JOIN m_guru c ON b.id_guru = c.id
             WHERE kelompok = 'KOG' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $d['det_siswa']['idkelas'] . "' AND b.tasm= '" . $tasm . "' ORDER BY kkm ASC")->result_array();
        
        foreach ($q_mapel as $i => $m) {
            
            $kkmx = $m['kkm'];

            $idx = $m['id'];
            $d['kog'] .= '<tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            foreach ($array1[$idx]['h'] as $aspect) {
                $aspect_array = explode("//", $aspect);
                $d['kog'] .= '<tr>
                    <td colspan="2" style="padding: 15px 10px;width:200px">' . $aspect_array[1] . '</td>';
                if ($aspect_array[0] == 1) {
                    $d['kog'] .= '
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 2) {
                    $d['kog'] .= '
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 3){
                    $d['kog'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            </tr>';
                }else{
                    $d['kog'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            </tr>';
                }

            }

        }
        $q_catatan_kog_final = $this->db->query("SELECT 
                                a.*
                                FROM t_catatan_kog_final a 
                                WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm' ORDER BY a.id DESC LIMIT 1")->row_array();
        $d['ta_catatan_kog_final'] .= str_replace("\n", "<br>", $q_catatan_kog_final['catatan_final'] ?? '');
        //no BI
        $q_mapel = $this->db->query("SELECT a.id as id,kkm,a.nama as nama, c.nama as namaguru FROM m_mapel a
                                        INNER JOIN t_guru_mapel b ON a.id = b.id_mapel
                                        INNER JOIN m_guru c ON b.id_guru = c.id
             WHERE kelompok = 'BI' AND tambahan_sub = 'NO' AND b.id_kelas= '" . $d['det_siswa']['idkelas'] . "' AND b.tasm= '" . $tasm . "' ORDER BY kkm ASC")->result_array();
        
        foreach ($q_mapel as $i => $m) {
            
            $kkmx = $m['kkm'];

            $idx = $m['id'];
            if ($m['nama'] =='Memahami Bahasa'){
                $d['bi'] .= '<tr>
                    <td colspan="10">Bahasa Indonesia</td>
                    </tr><tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            }elseif ($m['nama'] =='Understanding Language'){
                 $d['bi'] .= '<tr>
                    <td colspan="10">English</td>
                    </tr><tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            }else{
                $d['bi'] .= '<tr>
                    <td colspan="10">' . $m['nama'] . '</td>
                    </tr>';
            }
            
            foreach ($array1[$idx]['h'] as $aspect) {
                $aspect_array = explode("//", $aspect);
                $d['bi'] .= '<tr>
                    <td colspan="2" style="padding: 15px 10px;width:200px">' . $aspect_array[1] . '</td>';
                if ($aspect_array[0] == 1) {
                    $d['bi'] .= '
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 2) {
                    $d['bi'] .= '
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            </tr>';
                } elseif ($aspect_array[0] == 3){
                    $d['bi'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            <td colspan="2"></td>
                            </tr>';
                }else{
                    $d['bi'] .= '
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2"></td>
                            <td colspan="2" style="font-family:freeserif;text-align:center;">&#10004;</td>
                            </tr>';
                }

            }

        }
        $q_catatan_bi_final = $this->db->query("SELECT 
                                a.*
                                FROM t_catatan_bi_final a 
                                WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm' ORDER BY a.id DESC LIMIT 1")->row_array();
        $d['ta_catatan_bi_final'] .= str_replace("\n", "<br>", $q_catatan_bi_final['catatan_final'] ?? '');

        
        $d['det_raport'] = $get_tasm = $this->db->query("SELECT tahun, nama_kepsek, nip_kepsek, tgl_raport, tgl_raport_kelas3, tema, tema_pg, tema_kgb FROM tahun WHERE tahun = '$tasm'")->row_array();
        if ((int) $siswa['tingkat'] === 1) {
            $d['det_raport']['tema'] = $d['det_raport']['tema_pg'];
        } elseif ((int) $siswa['tingkat'] === 3) {
            $d['det_raport']['tema'] = $d['det_raport']['tema_kgb'];
        }

        //utk naik kelas atau tidak
        $q_catatan = $this->db->query("SELECT 
                                    a.*
                                    FROM t_naikkelas a 
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->row_array();
        $d['catatan'] = $q_catatan;
 // start new logic
        // Checksum so we only regenerate if data changed
        
        $payload  = ['nna' => $d['nna'],'sek' => $d['sek'],'fimo' => $d['fimo'],'kog' => $d['kog'],'ta_catatan_kog_final' => $d['ta_catatan_kog_final'],'bi' => $d['bi'],'as' => $d['as'],'math' => $d['math'],'q_nilai_absensi' => $d['nilai_absensi'],'ta_catatan_nna_final' => $d['ta_catatan_nna_final'], 'ta_catatan_sek_final' => $d['ta_catatan_sek_final'], 'ta_catatan_fimo_final' => $d['ta_catatan_fimo_final'], 'ta_catatan_bi_final' => $d['ta_catatan_bi_final'],'catatan'=>$d['catatan'], 'nilai_ekstra'=>$d['nilai_ekstra'],'prestasi'=>$d['prestasi'], 'tema'=>$d['det_raport']['tema'], 'nama_kepsek' => $d['det_raport']['nama_kepsek']];
        $payload['tgl_raport_kelas3'] = $d['det_raport']['tgl_raport_kelas3'];
        $templatePath = APPPATH . 'modules/cetak_raport/views/cetak_preschool.php';
        $templateChecksum = md5_file($templatePath);
        if ($templateChecksum === false) {
            log_message('error', 'Unable to checksum report template: ' . $templatePath);
            return false;
        }
        $checksum = md5(json_encode(['payload' => $payload, 'template' => $templateChecksum]));

        $safeName  = $this->_safe($d['det_siswa']['nama'] ?? 'SISWA');
        $safeKelas = $this->_safe($d['wali_kelas']['nmkelas'] ?? 'KELAS');
        $pdfPath   = $this->CACHE_BASE . "final-{$id_siswa}-{$tasm}-{$safeName}-{$safeKelas}.pdf";
        $metaPath  = $pdfPath . '.json';

        if (!$force && is_file($pdfPath) && is_file($metaPath)) {
            $meta = json_decode(@file_get_contents($metaPath), true);
            if (!empty($meta['checksum']) && $meta['checksum'] === $checksum) {
                // Stream the cached PDF with minimal memory use
                header('Content-Type: application/pdf');
                header('Content-Length: ' . filesize($pdfPath));
                header('Content-Disposition: inline; filename="' . basename($pdfPath) . '"');
                readfile($pdfPath);
                return;// already up-to-date
            }
        }
        $this->load->view('cetak_preschool', $d);
        $html = ob_get_clean();
        // Safety for heavy render
        @ini_set('memory_limit', '512M');
        @set_time_limit(0);

        // Generate PDF
        $autoload = FCPATH . $this->HTML2PDF_AUTOLOAD;
        if (!is_file($autoload)) {
            log_message('error', 'Html2Pdf autoload not found at: '.$autoload);
            return false;
        }
        require_once $autoload;

        try {
        $pdf = new Spipu\Html2Pdf\Html2Pdf('P', 'A4', 'en', true, 'UTF-8', array('7mm', '7mm', '10mm', '10mm'));
        $str = utf8_decode($html);
        $pdf->encoding = 'UTF-8';
        $pdf->setTestTdInOnePage(false);
        $pdf->WriteHTML($html);

            // Ensure cache base exists
            if (!is_dir($this->CACHE_BASE)) {
                @mkdir($this->CACHE_BASE, 0775, true);
            }

            $pdf->output($pdfPath, 'F');

            // Write meta
            @file_put_contents($metaPath, json_encode([
                'checksum'  => $checksum,
                'generated' => date('c'),
                'id_siswa'  => $id_siswa,
                'tasm'      => $tasm,
            ], JSON_PRETTY_PRINT));

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($pdfPath) . '"');
            readfile($pdfPath);
            exit;
        } catch (\Throwable $e) {
            log_message('error', 'PDF gen failed for id_siswa='.$id_siswa.' tasm='.$tasm.' : '.$e->getMessage());
            return false;
        }
    }
    public function cetak_projek($id_siswa, $tasm)
    {
        ob_start();
        $d = array();
        ini_set('display_errors', 0);

        $d['semester'] = substr($tasm, 4, 1);
        $d['ta'] = (substr($tasm, 0, 4)) . "/" . (substr($tasm, 0, 4) + 1);

        $siswa = $this->db->query("SELECT 
                                    a.nama, a.id as idsiswa, a.nis, a.nisn, c.tingkat, c.id idkelas
                                    FROM m_siswa a
                                    LEFT JOIN t_kelas_siswa b ON a.id = b.id_siswa
                                    LEFT JOIN m_kelas c ON b.id_kelas = c.id
                                    WHERE a.id = $id_siswa AND b.ta = '" . $d['ta'] . "'")->row_array();

        $d['det_siswa'] = $siswa;
        $tingkat = $siswa['tingkat'];
        $d['wali_kelas'] = $this->db->query("SELECT 
                                a.*, b.nama nmguru, b.nip, 
                                c.tingkat, c.nama nmkelas
                                FROM t_walikelas a 
                                INNER JOIN m_guru b ON a.id_guru = b.id 
                                INNER JOIN m_kelas c ON a.id_kelas = c.id
                                WHERE a.id_kelas = '" . $d['det_siswa']['idkelas'] . "' AND a.tasm = '" . $this->d['ta'] . "'")->row_array();

        // Start NILAI PENGETAHUAN //
        $ambil_np = $this->db->query("SELECT 
                                c.id idmapel, c.kelompok, c.kkm, a.tasm, c.kd_singkat, a.jenis, a.catatan, if(a.jenis='h',CONCAT(a.nilai,'//',d.nama_kd),a.nilai) nilai
                                FROM t_nilai_kelompok a
                                INNER JOIN t_guru_kelompok b ON a.id_guru_mapel = b.id
                                INNER JOIN m_kelompok c ON b.id_kelompok = c.id
                                INNER JOIN t_kelompok_kd d ON a.id_kelompok_kd = d.id
                                WHERE a.id_siswa = $id_siswa
                                AND a.tasm = '" . $tasm . "'
                                AND a.nilai != 0
                                ")->result_array();
        $ambil_np_submp = $this->db->query("SELECT 
                                    b.id_kelompok, c.kd_singkat
                                    FROM t_nilai_kelompok a
                                    INNER JOIN t_guru_kelompok b ON a.id_guru_mapel = b.id
                                    INNER JOIN m_kelompok c ON b.id_kelompok = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.tasm = '" . $tasm . "'
                                    GROUP BY b.id_kelompok")->result_array();

        $ambil_np_projek = $this->db->query("SELECT DISTINCT
                                                d.kelompok, d.nama, d.description, d.p_singkat
                                            FROM 
                                                t_nilai_kelompok a
                                                INNER JOIN t_guru_kelompok b ON a.id_guru_mapel = b.id
                                                INNER JOIN m_kelompok c ON b.id_kelompok = c.id
                                                INNER JOIN m_projek d ON c.kelompok = d.p_singkat
                                            WHERE
                                                a.id_siswa = $id_siswa AND a.tasm = '" . $tasm . "'
                                    GROUP BY b.id_kelompok")->result_array();
        $noprojek = 1;
        $d['nama_projek'] = $ambil_np_projek;
        foreach ($ambil_np_projek as $i) {
        $kelompokDescriptions = [
                                    "GHB"=>"Gaya Hidup Berkelanjutan","KL"=>"Kearifan Lokal","BTI"=>"Bhineka Tunggal Ika","BJR"=>"Bangunlah Jiwa dan Raganya","SD"=>"Suara Demokrasi","BBMN"=>"Berekayasa dan Berteknologi untuk Membangun NKRI","KW"=>"Kewirausahaan","IM"=>"Imajinasiku","ASB"=>"Aku Sayang Bumi","ACI"=>"Aku Cinta Indonesia","BB"=>"Bermain dan Bekerjasama"
                                ];
        $kelompok = $kelompokDescriptions[$i['kelompok']] ?? 'Unknown Kelompok';
        
        $d['projek'] .= '
                                    <tr>
                                        <td style="width:610px; padding: 10px 10px;"><b> Projek ' . $noprojek++ . ' | ' . $kelompok . '<br>' . $i['nama'] . '</b></td>
                                    </tr>
                                    <tr>
                                        <td style="width:610px; padding: 15px 10px;text-align: justify;">' . nl2br($i['description']) . '</td>
                                    </tr>   ';
        }
        $array1 = array();
        $d['nilai_projek'] = array();
        foreach ($ambil_np_submp as $a1) {
            $array1[$a1['id_kelompok']] = array();
        }
        $array_kkm = array();
        foreach ($ambil_np as $a2) {
            $idx = $a2['idmapel'];
            $kkmx = $a2['kkm'];
            $array_kkm[] = $kkmx;
            $lang_mapel = $a2['lang'];

            //$pc_nilai = explode("//", $a2['nilai']);

            if ($a2['jenis'] == "h") {
                $array1[$idx]['h'][] = $a2['nilai'];
                $d['nilai_projek'][$idx]['h'][] = $a2['nilai'];
            } else if ($a2['jenis'] == "t") {
                $array1[$idx]['t'] = $a2['nilai'];
            } else if ($a2['jenis'] == "a") {
                $array1[$idx]['a'] = $a2['nilai'];
            } else if ($a2['jenis'] == "c") {
                $array1[$idx]['c'] = $a2['catatan'];
            }
        }

        //MULAI HITUNG..
        $nilai_pengetahuan = array();
        foreach ($array1 as $k => $v) {

            $jumlah_h = !empty($array1[$k]['h']) ? sizeof($array1[$k]['h']) : 0;
            $jumlah_n_h = 0;

            $desk = array();
            
            if (!empty($array1[$k]['h'])) {
                $arrayh = max($array1[$k]['h']);
                $arrayhmin = min($array1[$k]['h']);
                $pc_nilai_hmin = explode("//", $arrayhmin);
                $pc_nilai_h = explode("//", $arrayh);
                $_desk = nilai_pre($kkmx, $pc_nilai_h[0], $lang_mapel);
                $do = do_lang($kkmx, $pc_nilai_h[0]);
                if ($lang_mapel == "eng") {

                    $_desk1 = 'However, you ' . $do . ' continue to develop your comprehension on how to';
                    $desk[$_desk][] = "on how to " . $pc_nilai_h[1];
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                } else {
                    $_desk1 = 'Akan tetapi, ananda harus tetap belajar dan banyak latihan di rumah untuk';
                    $desk[$pc_nilai_h[1]][] = "dengan " . $_desk;
                    $desk[$_desk1][] = $pc_nilai_hmin[1];
                }
                foreach ($array1[$k]['h'] as $j) {
                    $pc_nilai_h = explode("//", $j);
                    $jumlah_n_h += $pc_nilai_h[0];
                }
            } else {
                //biar ndak division by zero
                $jumlah_n_h = 1;
                $jumlah_h = 1;
            }
            $txt_desk = array();
            foreach ($desk as $r => $s) {
                $txt_desk[] = $r . " " . implode(", ", $s);
            }

            $__tengah = empty($array1[$k]['t']) ? 0 : $array1[$k]['t'];
            $__akhir = empty($array1[$k]['a']) ? 0 : $array1[$k]['a'];

            if ($tingkat == 1 || $tingkat == 2) {
                $_np = round(($jumlah_n_h / $jumlah_h), 0);
            } else {
            $_np = round((((2 * ($jumlah_n_h / $jumlah_h)) + $__tengah + $__akhir) / 4), 0);
            }

            $nilai_pengetahuan[$k]['nilai'] = number_format($_np);
            $nilai_pengetahuan[$k]['predikat'] = nilai_huruf($kkmx, $_np);
            if ($lang_mapel == 'eng') {
                $nilai_pengetahuan[$k]['desk'] = empty($array1[$k]['c']) ? 'You did ' . str_replace('; ', '. ', implode("; ", $txt_desk)) : $array1[$k]['c'];
            } else {
                $nilai_pengetahuan[$k]['desk'] = empty($array1[$k]['c']) ? 'Ananda telah ' . str_replace('; ', '. ', implode("; ", $txt_desk)) : $array1[$k]['c'];
            }

        }
        //echo j($nilai_pengetahuan);
        $d['nilai_pengetahuan'] = $nilai_pengetahuan;
        // END Nilai PENGETAHUAN

        
        // END Nilai PENGETAHUAN

       

        //===========================================================================
        //              START NIlai Ekstrakurikuler
        //===========================================================================
        $q_nilai_ekstra = $this->db->query("SELECT 
                                            b.nama, a.nilai, a.desk
                                            FROM t_nilai_ekstra a
                                            INNER JOIN m_ekstra b ON a.id_ekstra = b.id
                                            WHERE a.id_siswa = $id_siswa AND a.nilai != '-' AND a.tasm = '" . $tasm . "'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_ekstra'] = $q_nilai_ekstra;

        //===========================================================================
        //              START NIlai Prestasi
        //===========================================================================
        $q_prestasi = $this->db->query("SELECT 
                                    a.*
                                    FROM t_prestasi a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['prestasi'] = $q_prestasi;
        //===========================================================================
        //              START NIlai Kl-1
        //=============nilai_ekstra==============================================================
        $q_kl1 = $this->db->query("SELECT 
                                    a.*
                                    FROM t_catatan_kl1 a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_kl1'] = $q_kl1;
        //===========================================================================
        //              START NIlai Kl-2
        //===========================================================================
        $q_kl2 = $this->db->query("SELECT 
                                    a.*
                                    FROM t_catatan_kl2 a 
                                    LEFT JOIN m_siswa c ON a.id_siswa = c.id
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->result_array();
        //echo $this->db->last_query();

        $d['nilai_kl2'] = $q_kl2;
        //===========================================================================
        //              START NIlai Absensi
        //===========================================================================
        $q_nilai_absensi = $this->db->query("SELECT 
                                            s, i, a
                                            FROM t_nilai_absensi
                                            WHERE id_siswa = $id_siswa AND tasm = '" . $tasm . "'")->row_array();

        $d['nilai_absensi'] = $q_nilai_absensi;

        $d['nilai_utama'] = '';
        $d['nilai_keterampilan'] = '';

        $kelompok = array("A", "B");


        $arr_huruf = array("a", "b", "c", "d", "e");

        $d['nilai_utama'] .= '';
        $no = 0;
        $noket = 0;

        $no++;
        $noket++;
        $d['tasm'] = $tasm;
        $d['det_raport'] = $get_tasm = $this->db->query("SELECT tahun, nama_kepsek, nip_kepsek, tgl_raport, tgl_raport_kelas3 FROM tahun WHERE tahun = '$tasm'")->row_array();

        //utk naik kelas atau tidak
        $q_catatan = $this->db->query("SELECT 
                                    a.*
                                    FROM t_naikkelas a 
                                    WHERE a.id_siswa = $id_siswa AND a.ta = '$tasm'")->row_array();
        $d['catatan'] = $q_catatan;
        if ($siswa['tingkat'] == '1' || $siswa['tingkat'] == '4'){
        $this->load->view('cetak_projek', $d);
        }else{
        $this->load->view('cetak_projek', $d);    
        }
        $html = ob_get_contents();
        ob_end_clean();

        require './aset/html2pdf/autoload.php';

        $pdf = new Spipu\Html2Pdf\Html2Pdf('P', 'A4', 'en', true, 'UTF-8', array('7mm', '7mm', '10mm', '10mm'));
        $str = utf8_decode($html);
        $pdf->encoding = 'UTF-8';
        $pdf->setTestTdInOnePage(false);
        $pdf->WriteHTML($html);
        $pdf->Output($d['det_siswa']['nama'].'-'.$d['wali_kelas']['nmkelas'].'-'.$tasm.'.pdf');
    }
    private function _safe(string $name): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    }
    public function index()
    {

        $wali = $this->session->userdata($this->sespre . "walikelas");

        $this->d['siswa_kelas'] = $this->db->query("SELECT 
                                                a.id_siswa, b.nama, c.tingkat
                                                FROM t_kelas_siswa a
                                                INNER JOIN m_siswa b ON a.id_siswa = b.id
                                                INNER JOIN m_kelas c ON a.id_kelas = c.id
                                                WHERE a.id_kelas = '" . $wali['id_walikelas'] . "' AND a.ta = '" . $this->d['ta'] . "' ORDER by b.nama asc")->result_array();

        $this->d['p'] = "list";
        $this->load->view("template_utama", $this->d);
    }

}