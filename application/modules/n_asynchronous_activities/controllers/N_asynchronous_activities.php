<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class N_asynchronous_activities extends CI_Controller {
    function __construct() {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');
        $this->d['admlevel'] = $this->session->userdata($this->sespre.'level');
        $this->d['url'] = "n_asynchronous_activities";
        
        $get_tasm = $this->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $this->d['tasm'] = $get_tasm['tahun'];
        $this->d['ta'] = substr($this->d['tasm'], 0, 4);
        
        $wali = $this->session->userdata($this->sespre."walikelas");
        if(empty($wali)){
            redirect('login');
        }
        $this->d['id_kelas'] = $wali['id_walikelas'];
        $this->d['nama_kelas'] = $wali['nama_walikelas'];
    }

    public function index() {
        $query = "SELECT a.*,
            (SELECT COUNT(id) FROM t_asynchronous_student_assignments WHERE id_activity = a.id AND status = 'Pending') as count_not_started,
            (SELECT COUNT(id) FROM t_asynchronous_student_assignments WHERE id_activity = a.id AND status = 'Submitted') as count_waiting,
            (SELECT COUNT(id) FROM t_asynchronous_student_assignments WHERE id_activity = a.id AND (status = 'Graded' OR status = 'Approved')) as count_completed,
            (SELECT COUNT(id) FROM t_asynchronous_student_assignments WHERE id_activity = a.id) as total_assigned
            FROM t_asynchronous_activities a 
            WHERE a.id_kelas = '".$this->d['id_kelas']."' AND a.tasm = '".$this->d['tasm']."' 
            ORDER BY a.created_at DESC";
        $this->d['data_activities'] = $this->db->query($query)->result_array();
        
        $this->d['p'] = "list";
        $this->load->view("template_utama", $this->d);
    }

    public function simpan() {
        $p = $this->input->post();
        
        $mode_form = $p['mode_form'];
        
        $title = $this->db->escape_str($p['title']);
        $link = $this->db->escape_str($p['link_activities']);
        $desc = $this->db->escape_str($p['description']);
        $deadline = $this->db->escape_str($p['deadline']);
        
        if ($mode_form == "add") {
            $this->db->query("INSERT INTO t_asynchronous_activities (tasm, id_kelas, title, link_activities, description, deadline) VALUES ('".$this->d['tasm']."', '".$this->d['id_kelas']."', '$title', '$link', '$desc', '$deadline')");
            
            $id_activity = $this->db->insert_id();
            
            // Get all students in the class
            $students = $this->db->query("SELECT id_siswa FROM t_kelas_siswa WHERE id_kelas = '".$this->d['id_kelas']."' AND ta = '".$this->d['ta']."'")->result_array();
            
            if(!empty($students)){
                foreach($students as $s){
                    $id_siswa = $s['id_siswa'];
                    $this->db->query("INSERT INTO t_asynchronous_student_assignments (id_activity, id_siswa, status) VALUES ('$id_activity', '$id_siswa', 'Pending')");
                }
            }
            
            $d['status'] = "ok";
            $d['data'] = "Data berhasil disimpan dan ditugaskan ke siswa.";
            
        } else if ($mode_form == "edit") {
            $id = $p['id'];
            $this->db->query("UPDATE t_asynchronous_activities SET title = '$title', link_activities = '$link', description = '$desc', deadline = '$deadline' WHERE id = '$id' AND id_kelas = '".$this->d['id_kelas']."'");
            
            $d['status'] = "ok";
            $d['data'] = "Data berhasil diupdate.";
        }
        
        j($d);
    }

    public function hapus($id) {
        $this->db->query("DELETE FROM t_asynchronous_activities WHERE id = '$id' AND id_kelas = '".$this->d['id_kelas']."'");
        $this->db->query("DELETE FROM t_asynchronous_student_assignments WHERE id_activity = '$id'");
        $d['status'] = "ok";
        $d['data'] = "Data berhasil dihapus.";
        j($d);
    }
    
    public function detail($id_activity) {
        $this->d['activity'] = $this->db->query("SELECT * FROM t_asynchronous_activities WHERE id = '$id_activity' AND id_kelas = '".$this->d['id_kelas']."'")->row_array();
        
        if(empty($this->d['activity'])){
            redirect('n_asynchronous_activities');
        }
        
        $this->d['student_assignments'] = $this->db->query("
            SELECT a.*, b.nama 
            FROM t_asynchronous_student_assignments a 
            JOIN m_siswa b ON a.id_siswa = b.id 
            WHERE a.id_activity = '$id_activity'
            ORDER BY b.nama ASC
        ")->result_array();
        
        $this->d['p'] = "detail";
        $this->load->view("template_utama", $this->d);
    }
    
    // New Modal Actions
    
    public function journal($id_siswa = null) {
        $query_students = "SELECT s.id, s.nama, 
            (SELECT COUNT(a.id) FROM t_asynchronous_student_assignments a JOIN t_asynchronous_activities ac ON a.id_activity = ac.id WHERE a.id_siswa = s.id AND ac.id_kelas = '".$this->d['id_kelas']."' AND (a.student_link IS NOT NULL OR a.status IN ('Submitted', 'Graded', 'Approved'))) as post_count
            FROM m_siswa s 
            JOIN t_kelas_siswa ks ON s.id = ks.id_siswa 
            WHERE ks.id_kelas = '".$this->d['id_kelas']."' AND ks.ta = '".$this->d['ta']."'
            ORDER BY s.nama ASC";
        $this->d['students'] = $this->db->query($query_students)->result_array();
        
        $this->d['selected_student'] = $id_siswa;
        
        $where = "";
        if($id_siswa != null){
            $where = " AND a.id_siswa = '".$this->db->escape_str($id_siswa)."'";
        }
        
        $query_feed = "SELECT a.*, s.nama as student_name, ac.title as activity_title, ac.description, ac.link_activities
            FROM t_asynchronous_student_assignments a
            JOIN m_siswa s ON a.id_siswa = s.id
            JOIN t_asynchronous_activities ac ON a.id_activity = ac.id
            WHERE ac.id_kelas = '".$this->d['id_kelas']."' 
            AND (a.student_link IS NOT NULL OR a.status IN ('Submitted', 'Graded', 'Approved'))
            $where
            ORDER BY a.submitted_at DESC, a.id DESC";
            
        $assignments = $this->db->query($query_feed)->result_array();
        
        foreach($assignments as &$assignment) {
            $id_assignment = $assignment['id'];
            $likes = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment'")->row_array();
            $assignment['total_likes'] = $likes['total'];
            
            $comments = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_comments WHERE id_assignment = '$id_assignment'")->row_array();
            $assignment['total_comments'] = $comments['total'];
            
            $comments_list = $this->db->query("
                SELECT c.*, 
                CASE 
                    WHEN c.user_type = 'guru' THEN (SELECT g.nama FROM m_admin a JOIN m_guru g ON a.konid = g.id WHERE a.id = c.user_id)
                    WHEN c.user_type = 'siswa' THEN (SELECT nama FROM m_siswa WHERE id = c.user_id)
                    ELSE 'Unknown'
                END as user_name
                FROM t_asynchronous_comments c 
                WHERE c.id_assignment = '$id_assignment'
                ORDER BY c.created_at ASC
            ")->result_array();
            $assignment['comments_list'] = $comments_list;
            
            $teacher_id = $this->session->userdata($this->sespre."id");
            $check_like = $this->db->query("SELECT id FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment' AND user_id = '$teacher_id' AND user_type = 'guru'")->row_array();
            $assignment['is_liked'] = !empty($check_like);
        }
        
        $this->d['feed'] = $assignments;
        $this->d['p'] = "journal";
        $this->load->view("template_utama", $this->d);
    }
    
    public function get_assignment_details() {
        $id_assignment = $this->input->post('id_assignment');
        
        $assignment = $this->db->query("
            SELECT a.*, b.nama 
            FROM t_asynchronous_student_assignments a 
            JOIN m_siswa b ON a.id_siswa = b.id 
            WHERE a.id = '$id_assignment'
        ")->row_array();
        
        if($assignment) {
            // Count likes
            $likes = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment'")->row_array();
            $assignment['total_likes'] = $likes['total'];
            
            // Check if current teacher liked it
            $teacher_id = $this->session->userdata($this->sespre."id");
            $check_like = $this->db->query("SELECT id FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment' AND user_id = '$teacher_id' AND user_type = 'guru'")->row_array();
            $assignment['is_liked'] = !empty($check_like);
            
            // Get comments
            $comments = $this->db->query("
                SELECT c.*, 
                CASE 
                    WHEN c.user_type = 'guru' THEN (SELECT g.nama FROM m_admin a JOIN m_guru g ON a.konid = g.id WHERE a.id = c.user_id)
                    WHEN c.user_type = 'siswa' THEN (SELECT nama FROM m_siswa WHERE id = c.user_id)
                    ELSE 'Unknown'
                END as user_name
                FROM t_asynchronous_comments c 
                WHERE c.id_assignment = '$id_assignment'
                ORDER BY c.created_at ASC
            ")->result_array();
            
            $d['status'] = "ok";
            $d['assignment'] = $assignment;
            $d['comments'] = $comments;
        } else {
            $d['status'] = "error";
            $d['message'] = "Assignment not found";
        }
        
        j($d);
    }
    
    public function approve_assignment() {
        $id_assignment = $this->input->post('id_assignment');
        $this->db->query("UPDATE t_asynchronous_student_assignments SET status = 'Approved' WHERE id = '$id_assignment'");
        $d['status'] = "ok";
        j($d);
    }
    
    public function delete_assignment() {
        $id_assignment = $this->input->post('id_assignment');
        $this->db->query("UPDATE t_asynchronous_student_assignments SET status = 'Pending', student_link = NULL, student_note = NULL, submitted_at = NULL WHERE id = '$id_assignment'");
        $d['status'] = "ok";
        j($d);
    }
    
    public function toggle_like() {
        $id_assignment = $this->input->post('id_assignment');
        $teacher_id = $this->session->userdata($this->sespre."id");
        
        $check = $this->db->query("SELECT id FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment' AND user_id = '$teacher_id' AND user_type = 'guru'")->row_array();
        
        if($check) {
            $this->db->query("DELETE FROM t_asynchronous_likes WHERE id = '".$check['id']."'");
            $d['action'] = 'unliked';
        } else {
            $this->db->query("INSERT INTO t_asynchronous_likes (id_assignment, user_id, user_type, created_at) VALUES ('$id_assignment', '$teacher_id', 'guru', NOW())");
            $d['action'] = 'liked';
        }
        
        $likes = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment'")->row_array();
        $d['status'] = "ok";
        $d['total_likes'] = $likes['total'];
        j($d);
    }
    
    public function add_comment() {
        $id_assignment = $this->input->post('id_assignment');
        $comment = $this->db->escape_str($this->input->post('comment'));
        $teacher_id = $this->session->userdata($this->sespre."id");
        
        if(!empty($comment)) {
            $this->db->query("INSERT INTO t_asynchronous_comments (id_assignment, user_id, user_type, comment_text, created_at) VALUES ('$id_assignment', '$teacher_id', 'guru', '$comment', NOW())");
        }
        
        $d['status'] = "ok";
        j($d);
    }
}
