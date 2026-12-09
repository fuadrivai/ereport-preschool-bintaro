<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared service for the five Final Report Note modules.
 * Centralizes session validation, safe text normalization, Excel export/import,
 * and transactional upsert persistence so none of the modules drop or overwrite notes.
 */
class Final_report_note_service
{
    /** @var CI_Controller */
    private $ci;

    /** @var string[] */
    private $kolom_xl = array(
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M',
        'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'
    );

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /**
     * Initialize shared controller state and enforce active homeroom teacher session.
     */
    public function init($controller, $url, $is_ajax = false)
    {
        $sespre = $this->ci->config->item('session_name_prefix');
        $controller->sespre = $sespre;

        $valid = (bool) $this->ci->session->userdata($sespre . 'valid');
        $user = (string) $this->ci->session->userdata($sespre . 'user');
        $level = (string) $this->ci->session->userdata($sespre . 'level');
        $konid = (int) $this->ci->session->userdata($sespre . 'konid');
        $wali = $this->ci->session->userdata($sespre . 'walikelas');

        if (!$valid || $user === '' || $level !== 'guru' || $konid <= 0) {
            if ($is_ajax) {
                $this->json_error('Sesi login Anda telah berakhir. Silakan refresh halaman dan login kembali.');
                return false;
            }
            redirect('login');
            exit;
        }

        $get_tasm = $this->ci->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $tasm = isset($get_tasm['tahun']) ? (string) $get_tasm['tahun'] : '';
        $ta = substr($tasm, 0, 4);

        $id_kelas = (is_array($wali) && !empty($wali['id_walikelas'])) ? (int) $wali['id_walikelas'] : 0;
        $nama_kelas = (is_array($wali) && isset($wali['nama_walikelas'])) ? (string) $wali['nama_walikelas'] : '';

        // Recover homeroom assignment from DB if session walikelas was stale/empty.
        if ($id_kelas <= 0 && $ta !== '') {
            $row_wali = $this->ci->db->query(
                "SELECT a.id_kelas, b.nama AS nmkelas
                 FROM t_walikelas a
                 INNER JOIN m_kelas b ON a.id_kelas = b.id
                 WHERE a.tasm = ? AND a.id_guru = ?
                 LIMIT 1",
                array($ta, $konid)
            )->row_array();
            if (!empty($row_wali)) {
                $id_kelas = (int) $row_wali['id_kelas'];
                $nama_kelas = (string) $row_wali['nmkelas'];
            }
        }

        if ($id_kelas <= 0) {
            if ($is_ajax) {
                $this->json_error('Anda belum terdaftar sebagai wali kelas aktif.');
                return false;
            }
            show_error('Anda belum terdaftar sebagai wali kelas aktif.', 403);
            return false;
        }

        $controller->d['admlevel'] = $level;
        $controller->d['admkonid'] = $konid;
        $controller->d['url'] = $url;
        $controller->d['nama_form'] = 'f_setmapel';
        $controller->d['tasm'] = $tasm;
        $controller->d['ta'] = $ta;
        $controller->d['id_kelas'] = $id_kelas;
        $controller->d['nama_kelas'] = $nama_kelas;

        return true;
    }

    /**
     * Render the list of students and their final notes.
     */
    public function index($controller, $table)
    {
        $id_kelas = (int) $controller->d['id_kelas'];
        $tasm = (string) $controller->d['tasm'];
        $ta = (string) $controller->d['ta'];

        $sql = "SELECT
                    a.id_siswa,
                    b.nama,
                    IFNULL(c.catatan_mid, '') AS catatan_mid,
                    IFNULL(c.catatan_final, '') AS catatan_final
                FROM t_kelas_siswa a
                INNER JOIN m_siswa b ON a.id_siswa = b.id
                LEFT JOIN {$table} c ON c.id = (
                    SELECT c2.id
                    FROM {$table} c2
                    WHERE c2.id_siswa = a.id_siswa AND c2.ta = ?
                    ORDER BY c2.id DESC
                    LIMIT 1
                )
                WHERE a.id_kelas = ? AND a.ta = ?
                ORDER BY b.nama ASC";

        $controller->d['siswa_kelas'] = $this->ci->db->query($sql, array($tasm, $id_kelas, $ta))->result_array();
        $controller->d['mode_form'] = 'edit';
        $controller->d['p'] = 'list';
        $controller->load->view('template_utama', $controller->d);
    }

    /**
     * Handle AJAX save from the web form using transactional upserts.
     */
    public function simpan($controller, $table)
    {
        $p = $this->ci->input->post();
        if (empty($p) || !isset($p['jumlah'])) {
            $this->json_error('Data form tidak lengkap.');
            return;
        }

        $tasm = (string) $controller->d['tasm'];
        $ta = (string) $controller->d['ta'];
        $id_kelas = (int) $controller->d['id_kelas'];
        $jumlah = (int) $p['jumlah'];

        $allowed_ids = $this->get_class_student_ids($id_kelas, $ta);
        if (empty($allowed_ids)) {
            $this->json_error('Data siswa di kelas ini tidak ditemukan.');
            return;
        }

        $this->ci->db->trans_begin();

        for ($i = 1; $i < $jumlah; $i++) {
            if (!isset($p['id_siswa_' . $i])) {
                continue;
            }
            $id_siswa = (int) $p['id_siswa_' . $i];
            if (!isset($allowed_ids[$id_siswa])) {
                continue;
            }

            $raw_note = isset($p['catatan_final_' . $i]) ? $p['catatan_final_' . $i] : '';
            $catatan_final = $this->normalize_note($raw_note);

            if (!$this->upsert_note($table, $id_siswa, $tasm, $catatan_final)) {
                $this->ci->db->trans_rollback();
                $this->json_error('Gagal menyimpan catatan ke database. Silakan coba lagi.');
                return;
            }
        }

        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            $this->json_error('Transaksi penyimpanan gagal. Tidak ada perubahan yang disimpan.');
            return;
        }

        $this->ci->db->trans_commit();
        j(array('status' => 'ok', 'data' => 'Data berhasil disimpan..'));
    }

    /**
     * Export the class Final Report Note Excel template directly from t_kelas_siswa.
     */
    public function import($controller, $table, $bawa, $file_label)
    {
        $id_kelas = (int) $controller->d['id_kelas'];
        if ((int) $bawa !== $id_kelas) {
            show_error('Anda tidak memiliki akses ke kelas ini.', 403);
            return;
        }

        $tasm = (string) $controller->d['tasm'];
        $ta = (string) $controller->d['ta'];
        $admkonid = (int) $controller->d['admkonid'];

        $detil_guru = $this->ci->db->query(
            "SELECT id, nama FROM m_guru WHERE id = ?",
            array($admkonid)
        )->row_array();

        $q_nilai_ta = $this->ci->db->query(
            "SELECT
                d.nama AS nmsiswa,
                a.id_siswa,
                IFNULL(n.catatan_mid, '') AS catatan_mid,
                IFNULL(n.catatan_final, '') AS catatan_final
             FROM t_kelas_siswa a
             INNER JOIN m_siswa d ON a.id_siswa = d.id
             LEFT JOIN {$table} n ON n.id = (
                 SELECT n2.id
                 FROM {$table} n2
                 WHERE n2.id_siswa = a.id_siswa AND n2.ta = ?
                 ORDER BY n2.id DESC
                 LIMIT 1
             )
             WHERE a.id_kelas = ? AND a.ta = ?
             ORDER BY d.nama ASC",
            array($tasm, $id_kelas, $ta)
        )->result_array();

        if (empty($q_nilai_ta)) {
            $this->ci->session->set_flashdata('k', '<div class="alert alert-warning">Belum ada data siswa di kelas ini.</div>');
            redirect($controller->d['url'] . '/index');
            return;
        }

        $this->ci->load->library('excel');
        $objPHPExcel = new PHPExcel();

        $objPHPExcel->getProperties()->setCreator('MHIS e-Report')
            ->setLastModifiedBy('MHIS e-Report')
            ->setTitle('Final Report Notes - ' . $file_label)
            ->setSubject('Final Report Notes');

        $sheet = $objPHPExcel->getActiveSheet();
        $sheet->setCellValue('A1', 'Hanya isi pada cell dengan background HIJAU');
        $sheet->setCellValue('A2', 'Cukup isikan di isian text tanpa rumus');

        $sheet->getRowDimension('7')->setRowHeight(30);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);
        $sheet->getStyle('A1:A2')->getFont()->setSize(16);
        $sheet->getStyle('A1:A2')->getFont()->getColor()->setARGB(PHPExcel_Style_Color::COLOR_RED);

        $sheet->setCellValue('A5', 'ID Guru');
        $sheet->setCellValue('B5', $admkonid);
        $sheet->setCellValue('C5', isset($detil_guru['nama']) ? $detil_guru['nama'] : '');
        $sheet->setCellValue('A6', 'ID Kelas');
        $sheet->setCellValue('B6', $id_kelas);
        $sheet->setCellValue('C6', ': ' . $controller->d['nama_kelas']);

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
        $sheet->setCellValue('C7', 'Teachers Note');
        $sheet->getColumnDimension('C')->setWidth(100);
        $sheet->getColumnDimension('D')->setVisible(false);

        $bds = 8;
        $no = 1;
        foreach ($q_nilai_ta as $dn) {
            $note = html_entity_decode((string) $dn['catatan_final'], ENT_QUOTES, 'UTF-8');
            $sheet->setCellValue('A' . $bds, $no);
            $sheet->setCellValue('B' . $bds, $dn['nmsiswa']);
            $sheet->setCellValue('C' . $bds, $note);
            $sheet->setCellValue('D' . $bds, (int) $dn['id_siswa']);
            $sheet->setCellValue('E' . $bds, '');
            $bds++;
            $no++;
        }

        $koordinat_akhir = 'C' . ($bds - 1);
        $sheet->getStyle('C8:' . $koordinat_akhir)->applyFromArray(
            array(
                'fill' => array(
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('argb' => '01ff80')
                )
            )
        );

        $sheet->setTitle('Worksheet');

        $safe_kelas = preg_replace('/[^A-Za-z0-9_-]+/', '_', $controller->d['nama_kelas']);
        $safe_label = preg_replace('/[^A-Za-z0-9_-]+/', '_', $file_label);
        $nama_file = 'Final_Note_' . $safe_label . '_' . trim($safe_kelas, '_') . '.xlsx';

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

    /**
     * Render the Excel upload form.
     */
    public function upload($controller, $bawa)
    {
        $id_kelas = (int) $controller->d['id_kelas'];
        if ((int) $bawa !== $id_kelas) {
            show_error('Anda tidak memiliki akses ke kelas ini.', 403);
            return;
        }

        $detil_guru = $this->ci->db->query(
            "SELECT * FROM m_guru WHERE id = ?",
            array((int) $controller->d['admkonid'])
        )->row_array();

        $controller->d['bawa'] = $detil_guru ? $detil_guru : array('id' => $controller->d['admkonid']);
        $controller->d['id_kelas'] = $id_kelas;
        $controller->d['p'] = 'form';
        $controller->load->view('template_utama', $controller->d);
    }

    /**
     * Import Final Report Notes from uploaded Excel using unique temp filenames,
     * metadata validation, and transactional upserts.
     */
    public function import_nilai($controller, $table)
    {
        $url = $controller->d['url'];
        $id_kelas = (int) $controller->d['id_kelas'];
        $id_guru = (int) $controller->d['admkonid'];
        $tasm = (string) $controller->d['tasm'];
        $ta = (string) $controller->d['ta'];

        if (empty($_FILES['import_excel']) || $_FILES['import_excel']['error'] !== UPLOAD_ERR_OK) {
            $this->ci->session->set_flashdata('k', '<div class="alert alert-danger">Upload gagal: file Excel tidak diterima oleh server.</div>');
            redirect($url . '/upload/' . $id_kelas);
            return;
        }

        $orig_name = (string) $_FILES['import_excel']['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        if ($ext !== 'xlsx' && $ext !== 'xls') {
            $this->ci->session->set_flashdata('k', '<div class="alert alert-danger">Format file harus .xlsx atau .xls.</div>');
            redirect($url . '/upload/' . $id_kelas);
            return;
        }

        $temp_dir = './upload/temp/';
        if (!is_dir($temp_dir)) {
            @mkdir($temp_dir, 0775, true);
        }

        // Unique filename avoids concurrent upload collisions between teachers.
        $tmp = $temp_dir . uniqid($url . '_' . $id_kelas . '_', true) . '.' . $ext;
        if (!@move_uploaded_file($_FILES['import_excel']['tmp_name'], $tmp)) {
            $this->ci->session->set_flashdata('k', '<div class="alert alert-danger">Gagal menyimpan file sementara di server.</div>');
            redirect($url . '/upload/' . $id_kelas);
            return;
        }

        try {
            $this->ci->load->library('excel');
            $read = PHPExcel_IOFactory::createReaderForFile($tmp);
            $read->setReadDataOnly(true);
            $excel = $read->load($tmp);

            $_sheet = $excel->getSheetByName('Worksheet');
            if ($_sheet === null) {
                $_sheet = $excel->getSheet(0);
            }
            if ($_sheet === null) {
                throw new RuntimeException('Worksheet tidak ditemukan di dalam file Excel.');
            }

            $x_id_guru = (int) round((float) $this->read_cell_text($_sheet, 'B5'));
            $x_id_kelas = (int) round((float) $this->read_cell_text($_sheet, 'B6'));
            $header_c7 = strtolower(trim($this->read_cell_text($_sheet, 'C7')));
            $header_d7 = strtolower(trim($this->read_cell_text($_sheet, 'D7')));

            if ($x_id_guru !== $id_guru || $x_id_kelas !== $id_kelas) {
                $this->ci->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">File Excel tidak sesuai dengan akun guru atau kelas Anda. Pastikan mengunduh template dari menu Final Report Note kelas ini.</div>'
                );
                redirect($url . '/upload/' . $id_kelas);
                return;
            }

            // Guard against accidentally uploading a Midterm Note template (where D7 is "Final Note" and id_siswa is in E).
            if ($header_d7 !== '' || strpos($header_c7, 'midterm') !== false) {
                $this->ci->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">Template Excel yang diunggah bukan template Final Report Note. Silakan unduh ulang template dari halaman ini.</div>'
                );
                redirect($url . '/upload/' . $id_kelas);
                return;
            }

            $allowed_ids = $this->get_class_student_ids($id_kelas, $ta);
            if (empty($allowed_ids)) {
                $this->ci->session->set_flashdata('k', '<div class="alert alert-danger">Data siswa kelas tidak ditemukan.</div>');
                redirect($url . '/upload/' . $id_kelas);
                return;
            }

            $highest_row = (int) $_sheet->getHighestDataRow();
            $rows_to_save = array();
            $skipped_rows = 0;

            for ($b = 8; $b <= $highest_row; $b++) {
                $raw_id = $this->read_cell_text($_sheet, 'D' . $b);
                if ($raw_id === '' || !is_numeric($raw_id)) {
                    $raw_name = $this->read_cell_text($_sheet, 'B' . $b);
                    if ($raw_name !== '') {
                        $skipped_rows++;
                    }
                    continue;
                }

                $id_siswa = (int) round((float) $raw_id);
                if (!isset($allowed_ids[$id_siswa])) {
                    $skipped_rows++;
                    continue;
                }

                $raw_note = $this->read_cell_text($_sheet, 'C' . $b);
                $rows_to_save[$id_siswa] = $this->normalize_note($raw_note);
            }

            if (empty($rows_to_save)) {
                $this->ci->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">Tidak ada baris siswa yang valid di file Excel tersebut. Tidak ada data yang diubah.</div>'
                );
                redirect($url . '/upload/' . $id_kelas);
                return;
            }

            $this->ci->db->trans_begin();

            foreach ($rows_to_save as $id_siswa => $catatan_final) {
                if (!$this->upsert_note($table, $id_siswa, $tasm, $catatan_final)) {
                    $this->ci->db->trans_rollback();
                    $this->ci->session->set_flashdata(
                        'k',
                        '<div class="alert alert-danger">Gagal menyimpan data ke database. Tidak ada catatan yang diubah.</div>'
                    );
                    redirect($url . '/upload/' . $id_kelas);
                    return;
                }
            }

            if ($this->ci->db->trans_status() === false) {
                $this->ci->db->trans_rollback();
                $this->ci->session->set_flashdata(
                    'k',
                    '<div class="alert alert-danger">Transaksi database gagal. Silakan coba upload ulang.</div>'
                );
                redirect($url . '/upload/' . $id_kelas);
                return;
            }

            $this->ci->db->trans_commit();

            $msg = 'Berhasil mengunggah ' . count($rows_to_save) . ' catatan siswa.';
            if ($skipped_rows > 0) {
                $msg .= ' (' . $skipped_rows . ' baris tidak cocok dengan siswa kelas ini dan dilewati.)';
            }
            $this->ci->session->set_flashdata('k', '<div class="alert alert-success">' . $msg . '</div>');
            redirect($url . '/index');
        } catch (Throwable $e) {
            log_message('error', 'Final_report_note_service import_nilai error: ' . $e->getMessage());
            $this->ci->session->set_flashdata(
                'k',
                '<div class="alert alert-danger">Gagal membaca file Excel: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'
            );
            redirect($url . '/upload/' . $id_kelas);
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Return a lookup map [id_siswa => true] for the active class and academic year.
     */
    private function get_class_student_ids($id_kelas, $ta)
    {
        $rows = $this->ci->db->query(
            "SELECT id_siswa FROM t_kelas_siswa WHERE id_kelas = ? AND ta = ?",
            array((int) $id_kelas, (string) $ta)
        )->result_array();

        $map = array();
        foreach ($rows as $r) {
            $map[(int) $r['id_siswa']] = true;
        }
        return $map;
    }

    /**
     * Insert or update a student's final note for the active semester.
     */
    private function upsert_note($table, $id_siswa, $tasm, $catatan_final)
    {
        $existing = $this->ci->db->query(
            "SELECT id FROM {$table} WHERE ta = ? AND id_siswa = ? ORDER BY id ASC",
            array($tasm, (int) $id_siswa)
        )->result_array();

        if (empty($existing)) {
            return (bool) $this->ci->db->insert($table, array(
                'id_siswa' => (int) $id_siswa,
                'ta' => $tasm,
                'catatan_mid' => '',
                'catatan_final' => $catatan_final,
            ));
        }

        $this->ci->db->where('ta', $tasm);
        $this->ci->db->where('id_siswa', (int) $id_siswa);
        return (bool) $this->ci->db->update($table, array(
            'catatan_final' => $catatan_final,
        ));
    }

    /**
     * Read a PHPExcel cell safely as plain UTF-8 string (including RichText objects).
     */
    private function read_cell_text($sheet, $coordinate)
    {
        $val = $sheet->getCell($coordinate)->getCalculatedValue();
        if ($val instanceof PHPExcel_RichText) {
            $val = $val->getPlainText();
        }
        return trim((string) $val);
    }

    /**
     * Normalize note text without losing content on invalid UTF-8 sequences.
     */
    private function normalize_note($text)
    {
        $text = str_replace(array("\r\n", "\r"), "\n", (string) $text);
        $text = trim($text);

        if ($text === '') {
            return '-';
        }

        if (function_exists('mb_convert_encoding')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        } elseif (function_exists('iconv')) {
            $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $text);
            if ($clean !== false) {
                $text = $clean;
            }
        }

        // double_encode=false avoids corrupting already-encoded entities on repeated saves.
        $encoded = htmlspecialchars($text, ENT_QUOTES, 'UTF-8', false);
        return $encoded === '' ? '-' : $encoded;
    }

    private function json_error($message)
    {
        j(array('status' => 'gagal', 'data' => $message));
    }
}
