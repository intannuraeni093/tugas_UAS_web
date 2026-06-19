<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config.php';

$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$method = $_SERVER['REQUEST_METHOD'];

// READ - Membaca Data Surat
if ($method === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM projects ORDER BY id DESC");
        $projects = $stmt->fetchAll();
        
        foreach ($projects as &$proj) {
            $file_stmt = $pdo->prepare("SELECT file_name AS name, file_size AS size, file_path AS data, is_doc AS isDoc FROM project_files WHERE project_id = ?");
            $file_stmt->execute([$proj['id']]);
            $proj['files'] = $file_stmt->fetchAll();
            
            foreach ($proj['files'] as &$file) {
                $file['isDoc'] = (bool)$file['isDoc'];
            }
        }
        
        echo json_encode(['status' => 'success', 'data' => $projects]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// CREATE / UPDATE - Menyimpan atau Memperbarui Data Surat & Lampiran
elseif ($method === 'POST') {
    $is_update = isset($_POST['projectId']) && !empty($_POST['projectId']);
    
    try {
        $title = $_POST['projectTitle'] ?? '';
        $category = $_POST['projectCategory'] ?? '';
        $team = $_POST['projectTeam'] ?? '';
        $desc = $_POST['projectDesc'] ?? '';
        $signature = $_POST['projectSignature'] ?? '';
        
        if (empty($title) || empty($category) || empty($team)) {
            throw new Exception("Kolom nama surat, kategori, dan penanggung jawab wajib diisi.");
        }
        
        $pdo->beginTransaction();
        
        if ($is_update) {
            $id = $_POST['projectId'];
            $stmt = $pdo->prepare("UPDATE projects SET title = ?, category = ?, team = ?, description = ?, signature = ? WHERE id = ?");
            $stmt->execute([$title, $category, $team, $desc, $signature, $id]);
            
            // Hapus lampiran lama jika ada unggahan berkas baru
            if (isset($_FILES['projectFiles']) && !empty($_FILES['projectFiles']['name'][0])) {
                $old_files_stmt = $pdo->prepare("SELECT file_path FROM project_files WHERE project_id = ?");
                $old_files_stmt->execute([$id]);
                $old_files = $old_files_stmt->fetchAll();
                foreach($old_files as $of) {
                    if (file_exists($of['file_path'])) {
                        unlink($of['file_path']);
                    }
                }
                
                $delete_files_stmt = $pdo->prepare("DELETE FROM project_files WHERE project_id = ?");
                $delete_files_stmt->execute([$id]);
            }
            $project_id = $id;
        } else {
            $stmt = $pdo->prepare("INSERT INTO projects (title, category, team, description, signature) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $category, $team, $desc, $signature]);
            $project_id = $pdo->lastInsertId();
        }
        
        // Simpan Berkas Unggahan Lampiran Baru
        if (isset($_FILES['projectFiles'])) {
            $files = $_FILES['projectFiles'];
            $file_count = count($files['name']);
            
            for ($i = 0; $i < $file_count; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $files['tmp_name'][$i];
                    $original_name = basename($files['name'][$i]);
                    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
                    
                    $secure_name = uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
                    $dest_path = $upload_dir . $secure_name;
                    
                    if (move_uploaded_file($tmp_name, $dest_path)) {
                        $size_mb = number_format(($files['size'][$i] / 1024 / 1024), 2) . ' MB';
                        $is_doc = in_array(strtolower($extension), ['pdf', 'doc', 'docx']) ? 1 : 0;
                        
                        $file_stmt = $pdo->prepare("INSERT INTO project_files (project_id, file_name, file_size, file_path, is_doc) VALUES (?, ?, ?, ?, ?)");
                        $file_stmt->execute([$project_id, $original_name, $size_mb, $dest_path, $is_doc]);
                    }
                }
            }
        }
        
        $pdo->commit();
        echo json_encode([
            'status' => 'success', 
            'message' => $is_update ? 'Data surat berhasil diperbarui.' : 'Data surat berhasil diarsipkan.',
            'project_id' => $project_id
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// DELETE - Menghapus Arsip Surat beserta Berkas Fisiknya
elseif ($method === 'DELETE' || (isset($_GET['action']) && $_GET['action'] === 'delete')) {
    try {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"));
            $id = $data->id ?? null;
        }
        
        if (!$id) {
            throw new Exception("ID surat tidak valid untuk dihapus.");
        }
        
        $file_stmt = $pdo->prepare("SELECT file_path FROM project_files WHERE project_id = ?");
        $file_stmt->execute([$id]);
        $files = $file_stmt->fetchAll();
        foreach($files as $f) {
            if (file_exists($f['file_path'])) {
                unlink($f['file_path']);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['status' => 'success', 'message' => 'Arsip surat beserta lampiran berhasil dihapus secara permanen.']);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}
?>