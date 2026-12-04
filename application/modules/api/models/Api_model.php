<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api_model extends CI_Model {

    public function get_monthly_data($id_siswa) {
        $this->db->select('m.nama, t.desk');
        $this->db->from('t_nilai_monthly t');
        $this->db->join('m_monthly m', 't.id_ekstra = m.id');
        $this->db->where('t.id_siswa', $id_siswa);
        $this->db->where('t.desk !=', '-');  // Exclude empty strings
        
        $query = $this->db->get();
        
        return $query->result_array();
    }

    public function get_asynchronous_activities($id_siswa) {
        $this->db->select('a.*, asa.status, asa.student_note, asa.student_link, asa.submitted_at');
        $this->db->from('t_asynchronous_student_assignments asa');
        $this->db->join('t_asynchronous_activities a', 'asa.id_activity = a.id');
        $this->db->where('asa.id_siswa', $id_siswa);
        $this->db->order_by('a.created_at', 'DESC');
        
        $query = $this->db->get();
        
        return $query->result_array();
    }
        public function get_journal_feed($id_siswa, $id_kelas) {
        $query_feed = "SELECT a.*, s.nama as student_name, ac.title as activity_title, ac.description, ac.link_activities
            FROM t_asynchronous_student_assignments a
            JOIN m_siswa s ON a.id_siswa = s.id
            JOIN t_asynchronous_activities ac ON a.id_activity = ac.id
            WHERE ac.id_kelas = '".$this->db->escape_str($id_kelas)."' 
            AND (a.student_link IS NOT NULL OR a.status IN ('Submitted', 'Graded', 'Approved'))
            ORDER BY a.submitted_at DESC, a.id DESC";
            
        $assignments = $this->db->query($query_feed)->result_array();
        
        foreach($assignments as &$assignment) {
            $id_assignment = $assignment['id'];
            
            // Total Likes
            $likes = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment'")->row_array();
            $assignment['total_likes'] = $likes['total'];
            
            // Total Comments
            $comments = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_comments WHERE id_assignment = '$id_assignment'")->row_array();
            $assignment['total_comments'] = $comments['total'];
            
            // Comments List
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
            
            // Check if current student liked it
            $check_like = $this->db->query("SELECT id FROM t_asynchronous_likes WHERE id_assignment = '$id_assignment' AND user_id = '".$this->db->escape_str($id_siswa)."' AND user_type = 'siswa'")->row_array();
            $assignment['is_liked'] = !empty($check_like);
        }
        
        return $assignments;
    }
}
?>
