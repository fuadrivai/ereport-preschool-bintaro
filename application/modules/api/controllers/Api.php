<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Api extends CI_Controller {
	function __construct() {
        parent::__construct();
        $this->sespre = $this->config->item('session_name_prefix');
        $this->d['admlevel'] = $this->session->userdata($this->sespre.'level');
        $this->d['admkonid'] = $this->session->userdata($this->sespre.'konid');
        $this->d['walikelas'] = $this->session->userdata($this->sespre.'walikelas');
        $this->d['url'] = "api";
        $get_tasm = $this->db->query("SELECT tahun FROM tahun WHERE aktif = 'Y'")->row_array();
        $this->d['tasm'] = $get_tasm['tahun'];
        $this->d['ta'] = substr($this->d['tasm'], 0, 4);

    }
    
    public function get_monthly_data() {
        $niss = $this->input->get('nis');
        $nis = $p = explode("-", $niss)[0];

        if (empty($nis)) {
            $response = array('error' => 'Invalid nis parameter');
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        // Get id_siswa from m_siswa based on nis
        $id_siswa = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$nis."'")->row_array();

        if (!$id_siswa) {
            $response = array('error' => 'No student found with nis '.$nis);
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        $id_siswa = $id_siswa['id'];

        $this->load->model('Api_model');
        $data = $this->Api_model->get_monthly_data($id_siswa);

        $response = $data ? $data : array('error' => 'No data found for student with nis '.$nis);

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }

    public function get_asynchronous_activities() {
        $niss = $this->input->get('nis');
        $nis = $p = explode("-", $niss)[0];

        if (empty($nis)) {
            $response = array('error' => 'Invalid nis parameter');
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        // Get id_siswa from m_siswa based on nis
        $id_siswa = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$nis."'")->row_array();

        if (!$id_siswa) {
            $response = array('error' => 'No student found with nis '.$nis);
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        $id_siswa = $id_siswa['id'];

        $this->load->model('Api_model');
        $data = $this->Api_model->get_asynchronous_activities($id_siswa);

        $response = $data ? $data : array('error' => 'No data found for student with nis '.$nis);

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }
    public function submit_asynchronous_activity() {
        $p = $this->input->post();
        
        $niss = isset($p['nis']) ? $p['nis'] : (isset($p['id_siswa']) ? $p['id_siswa'] : '');
        $nis = explode("-", $niss)[0];

        $siswa = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$this->db->escape_str($nis)."'")->row_array();
        $id_siswa = $siswa ? $siswa['id'] : '';

        $id_activity = isset($p['id_activity']) ? $p['id_activity'] : '';
        $student_note = isset($p['student_note']) ? $this->db->escape_str($p['student_note']) : '';

        if (empty($id_siswa) || empty($id_activity)) {
            $response = array('status' => 'error', 'message' => 'Missing or invalid student (nis) or id_activity');
            return $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
        }

        // Check if assignment exists
        $check = $this->db->query("SELECT id FROM t_asynchronous_student_assignments WHERE id_activity = '$id_activity' AND id_siswa = '$id_siswa'")->row_array();
        
        if ($check) {
            $student_link = '';
            
            // Dynamically find the file key since the client sent 'file_'
            $file_key = '';
            if (isset($_FILES['file'])) {
                $file_key = 'file';
            } elseif (isset($_FILES['file_'])) {
                $file_key = 'file_';
            } elseif (!empty($_FILES)) {
                $keys = array_keys($_FILES);
                $file_key = $keys[0];
            }

            // Check if a file was uploaded
            if (!empty($file_key)) {
                if ($_FILES[$file_key]['error'] == UPLOAD_ERR_OK) {
                    try {
                        require_once FCPATH . 'vendor/autoload.php';
                        
                        $client = new \Google\Client();
                        $client->setAuthConfig(APPPATH . 'config/preschool-uploads-955d037f3c66.json');
                        $client->addScope(\Google\Service\Drive::DRIVE_FILE);
                        
                        $driveService = new \Google\Service\Drive($client);
                        
                        $fileMetadata = new \Google\Service\Drive\DriveFile(array(
                            'name' => $_FILES[$file_key]['name'],
                            'parents' => array('1Rs6nlqUm24Kahxxv5hBF-I6hnTU6OmdB')
                        ));
                        
                        $client->setDefer(true);
                        
                        $request = $driveService->files->create($fileMetadata, array(
                            'supportsAllDrives' => true,
                            'fields' => 'id, webViewLink'
                        ));
                        
                        $chunkSizeBytes = 25 * 1024 * 1024; // 25MB chunks
                        $media = new \Google\Http\MediaFileUpload(
                            $client,
                            $request,
                            $_FILES[$file_key]['type'],
                            null,
                            true,
                            $chunkSizeBytes
                        );
                        $media->setFileSize(filesize($_FILES[$file_key]['tmp_name']));
                        
                        $status = false;
                        $handle = fopen($_FILES[$file_key]['tmp_name'], "rb");
                        while (!$status && !feof($handle)) {
                            $chunk = fread($handle, $chunkSizeBytes);
                            $status = $media->nextChunk($chunk);
                        }
                        fclose($handle);
                        $client->setDefer(false);
                        
                        $file = $status;
                        
                        // Make file publicly readable so teachers can view the link
                        $permission = new \Google\Service\Drive\Permission(array(
                            'type' => 'anyone',
                            'role' => 'reader'
                        ));
                        $driveService->permissions->create($file->id, $permission, array('supportsAllDrives' => true));
                        
                        // The Google Drive link
                        $student_link = $file->webViewLink;
                        
                    } catch (Exception $e) {
                        $response = array('status' => 'error', 'message' => 'Failed to upload to Google Drive: ' . $e->getMessage());
                        return $this->output
                             ->set_content_type('application/json')
                             ->set_output(json_encode($response));
                    }
                } else {
                    // File was sent but had a PHP upload error
                    $response = array('status' => 'error', 'message' => 'File upload failed. PHP Error code: ' . $_FILES[$file_key]['error']);
                    return $this->output
                         ->set_content_type('application/json')
                         ->set_output(json_encode($response));
                }
            }

            // Fallback for manually sent links (if not using file upload)
            if (empty($student_link) && !empty($p['student_link'])) {
                $student_link = $this->db->escape_str($p['student_link']);
            }
            
            $link_query_part = !empty($student_link) ? ", student_link = '$student_link'" : "";

            // Update assignment status to Submitted and save link
            $this->db->query("
                UPDATE t_asynchronous_student_assignments 
                SET status = 'Submitted', 
                    student_note = '$student_note',
                    submitted_at = NOW()
                    $link_query_part
                WHERE id_activity = '$id_activity' AND id_siswa = '$id_siswa'
            ");
            $response = array('status' => 'ok', 'message' => 'Activity submitted successfully', 'link' => $student_link);
        } else {
            $response = array('status' => 'error', 'message' => 'Assignment not found for this student');
        }

        return $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }
    public function get_journal() {
        $niss = $this->input->get('nis');
        $nis = $p = explode("-", $niss)[0];

        if (empty($nis)) {
            $response = array('error' => 'Invalid nis parameter');
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        $id_siswa_row = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$this->db->escape_str($nis)."'")->row_array();

        if (!$id_siswa_row) {
            $response = array('error' => 'No student found with nis '.$nis);
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }

        $id_siswa = $id_siswa_row['id'];
        
        $kelas = $this->db->query("SELECT id_kelas FROM t_kelas_siswa WHERE id_siswa = '$id_siswa' AND ta = '".$this->d['ta']."'")->row_array();
        if (!$kelas) {
            $response = array('error' => 'Student is not assigned to any class for current academic year');
            $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
            return;
        }
        
        $id_kelas = $kelas['id_kelas'];

        $this->load->model('Api_model');
        $data = $this->Api_model->get_journal_feed($id_siswa, $id_kelas);

        $response = $data ? $data : array();

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }

    public function toggle_like_journal() {
        $p = $this->input->post();
        
        $niss = isset($p['nis']) ? $p['nis'] : '';
        $nis = explode("-", $niss)[0];

        $siswa = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$this->db->escape_str($nis)."'")->row_array();
        $id_siswa = $siswa ? $siswa['id'] : '';

        $id_assignment = isset($p['id_assignment']) ? $p['id_assignment'] : '';

        if (empty($id_siswa) || empty($id_assignment)) {
            $response = array('status' => 'error', 'message' => 'Missing or invalid student (nis) or id_assignment');
            return $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
        }

        $check = $this->db->query("SELECT id FROM t_asynchronous_likes WHERE id_assignment = '".$this->db->escape_str($id_assignment)."' AND user_id = '$id_siswa' AND user_type = 'siswa'")->row_array();
        
        if($check) {
            $this->db->query("DELETE FROM t_asynchronous_likes WHERE id = '".$check['id']."'");
            $action = 'unliked';
        } else {
            $this->db->query("INSERT INTO t_asynchronous_likes (id_assignment, user_id, user_type, created_at) VALUES ('".$this->db->escape_str($id_assignment)."', '$id_siswa', 'siswa', NOW())");
            $action = 'liked';
        }
        
        $likes = $this->db->query("SELECT COUNT(*) as total FROM t_asynchronous_likes WHERE id_assignment = '".$this->db->escape_str($id_assignment)."'")->row_array();
        $response = array('status' => 'ok', 'action' => $action, 'total_likes' => $likes['total']);
        
        return $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }

    public function add_comment_journal() {
        $p = $this->input->post();
        
        $niss = isset($p['nis']) ? $p['nis'] : '';
        $nis = explode("-", $niss)[0];

        $siswa = $this->db->query("SELECT id FROM m_siswa WHERE nis = '".$this->db->escape_str($nis)."'")->row_array();
        $id_siswa = $siswa ? $siswa['id'] : '';

        $id_assignment = isset($p['id_assignment']) ? $p['id_assignment'] : '';
        $comment = isset($p['comment']) ? $this->db->escape_str($p['comment']) : '';

        if (empty($id_siswa) || empty($id_assignment)) {
            $response = array('status' => 'error', 'message' => 'Missing or invalid student (nis) or id_assignment');
            return $this->output
                 ->set_content_type('application/json')
                 ->set_output(json_encode($response));
        }

        if(!empty($comment)) {
            $this->db->query("INSERT INTO t_asynchronous_comments (id_assignment, user_id, user_type, comment_text, created_at) VALUES ('".$this->db->escape_str($id_assignment)."', '$id_siswa', 'siswa', '$comment', NOW())");
            $response = array('status' => 'ok', 'message' => 'Comment added successfully');
        } else {
            $response = array('status' => 'error', 'message' => 'Comment text is empty');
        }
        
        return $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response));
    }
    public function get_pending_activities() {
        $query = $this->db->query("
            SELECT a.id, a.title, k.nama 
            FROM t_asynchronous_activities a 
            JOIN m_kelas k ON a.id_kelas = k.id 
            WHERE a.status = '0'
        ");
        $data = $query->result_array();

        $response_data = array('status' => 'ok', 'message' => 'No pending activities found to send.');

        if (!empty($data)) {
            $success_count = 0;
            $failed_count = 0;
            $responses = array();
            
            foreach ($data as $row) {
                $payload = array(
                    'type'  => 'asyncronous_activities',
                    'notif_name' => $row['title'],
                    'grade_name'  => $row['nama']
                );

                // Send to webhook
                $ch = curl_init('https://whatsapp.mhis.link/filewebhook/app/index.php');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                
                $curl_response = curl_exec($ch);
                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                // If the request was successful (HTTP 200), update the status
                if ($curl_response !== false && $httpcode >= 200 && $httpcode < 300) {
                    $this->db->where('id', $row['id']);
                    $this->db->update('t_asynchronous_activities', array('status' => '1'));
                    $success_count++;
                } else {
                    $failed_count++;
                }
                
                $responses[] = json_decode($curl_response);
            }

            $response_data = array(
                'status' => 'success', 
                'message' => "$success_count activities sent and updated. $failed_count failed.",
                'webhook_responses' => $responses
            );
        }

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($response_data));
    }
}