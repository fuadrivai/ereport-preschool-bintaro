<?php
defined('BASEPATH') or exit('No direct script access allowed');

class N_catatan_sek_final extends CI_Controller
{
    private $table = 't_catatan_sek_final';
    private $module_url = 'n_catatan_sek_final';
    private $file_label = 'Sosial_Emosional_Kemandirian';
    private $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('final_report_note_service');
        $is_ajax = ($this->router->fetch_method() === 'simpan');
        $this->ready = $this->final_report_note_service->init($this, $this->module_url, $is_ajax);
    }

    public function simpan()
    {
        if (!$this->ready) {
            return;
        }
        $this->final_report_note_service->simpan($this, $this->table);
    }

    public function index()
    {
        if (!$this->ready) {
            return;
        }
        $this->final_report_note_service->index($this, $this->table);
    }

    public function import($bawa = null)
    {
        if (!$this->ready) {
            return;
        }
        if ($bawa === null) {
            $bawa = $this->d['id_kelas'];
        }
        $this->final_report_note_service->import($this, $this->table, $bawa, $this->file_label);
    }

    public function upload($bawa = null)
    {
        if (!$this->ready) {
            return;
        }
        if ($bawa === null) {
            $bawa = $this->d['id_kelas'];
        }
        $this->final_report_note_service->upload($this, $bawa);
    }

    public function import_nilai()
    {
        if (!$this->ready) {
            return;
        }
        $this->final_report_note_service->import_nilai($this, $this->table);
    }
}
