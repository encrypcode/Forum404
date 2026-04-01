<?php
// ZeroShell v1.0 - Simple File Manager
// WARNING: For authorized system administration only

session_start();

// Simple authentication
$password = 'admin123'; // Change this!
if (!isset($_SESSION['loggedin'])) {
    if (isset($_POST['password']) && $_POST['password'] === $password) {
        $_SESSION['loggedin'] = true;
    } else {
        echo '<!DOCTYPE html>
        <html>
        <head><title>Login - ZeroShell</title>
        <style>
            body{background:#111;color:#0f0;font-family:monospace;text-align:center;margin-top:100px;}
            input{padding:10px;margin:10px;background:#222;color:#0f0;border:1px solid #0f0;}
            button{padding:10px 20px;background:#0f0;color:#000;border:none;cursor:pointer;}
        </style></head>
        <body>
            <h1>🔐 ZeroShell v1.0</h1>
            <form method="POST">
                <input type="password" name="password" placeholder="Password" required><br>
                <button type="submit">Login</button>
            </form>
        </body></html>';
        exit;
    }
}

// Current directory
$dir = isset($_GET['dir']) ? $_GET['dir'] : '.';
$dir = realpath($dir);
if ($dir === false) $dir = '.';

// Security: Prevent directory traversal
if (strpos($dir, '..') !== false) {
    $dir = '.';
}

// Functions
function formatSize($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $target = isset($_GET['target']) ? $_GET['target'] : '';
    $target_path = $dir . '/' . $target;
    
    switch ($action) {
        case 'delete':
            if (is_file($target_path)) {
                unlink($target_path);
            } elseif (is_dir($target_path)) {
                array_map('unlink', glob("$target_path/*.*"));
                rmdir($target_path);
            }
            header("Location: ?dir=" . urlencode($dir));
            exit;
            
        case 'rename':
            if (isset($_POST['newname'])) {
                $newname = $_POST['newname'];
                rename($target_path, $dir . '/' . $newname);
                header("Location: ?dir=" . urlencode($dir));
                exit;
            }
            break;
            
        case 'edit':
            if (isset($_POST['content'])) {
                file_put_contents($target_path, $_POST['content']);
                header("Location: ?dir=" . urlencode($dir) . "&view=" . urlencode($target));
                exit;
            }
            break;
            
        case 'mkdir':
            if (isset($_POST['dirname'])) {
                mkdir($dir . '/' . $_POST['dirname'], 0755);
                header("Location: ?dir=" . urlencode($dir));
                exit;
            }
            break;
    }
}

// Handle file upload
if (isset($_FILES['file'])) {
    $upload_path = $dir . '/' . basename($_FILES['file']['name']);
    move_uploaded_file($_FILES['file']['tmp_name'], $upload_path);
    header("Location: ?dir=" . urlencode($dir));
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>ZeroShell v1.0 - <?php echo htmlspecialchars($dir); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: #0a0a0a; 
            color: #0f0; 
            font-family: 'Courier New', monospace; 
            padding: 20px;
            font-size: 14px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { 
            background: #111; 
            padding: 15px; 
            border: 1px solid #0f0; 
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .current-dir { 
            color: #0ff; 
            word-break: break-all;
            font-weight: bold;
        }
        .file-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px;
        }
        .file-table th, .file-table td { 
            border: 1px solid #333; 
            padding: 10px; 
            text-align: left;
        }
        .file-table th { 
            background: #222; 
            color: #0f0;
        }
        .file-table tr:hover { background: rgba(0, 255, 0, 0.05); }
        .file-icon { color: #ff0; margin-right: 5px; }
        .folder-icon { color: #0ff; margin-right: 5px; }
        .actions { margin: 5px 0; }
        .btn { 
            display: inline-block; 
            padding: 5px 10px; 
            margin: 2px;
            background: #222; 
            color: #0f0; 
            border: 1px solid #0f0; 
            text-decoration: none; 
            cursor: pointer;
            font-size: 12px;
        }
        .btn:hover { background: #0f0; color: #000; }
        .danger { border-color: #f00; color: #f00; }
        .danger:hover { background: #f00; color: #000; }
        .upload-box { 
            background: #111; 
            padding: 20px; 
            border: 1px solid #0f0;
            margin-bottom: 20px;
        }
        .form-group { margin: 10px 0; }
        input[type="text"], input[type="file"] { 
            padding: 8px; 
            background: #222; 
            color: #0f0; 
            border: 1px solid #0f0; 
            width: 300px;
        }
        textarea { 
            width: 100%; 
            height: 400px; 
            background: #111; 
            color: #0f0; 
            border: 1px solid #0f0; 
            padding: 10px;
            font-family: 'Courier New', monospace;
        }
        .breadcrumb { margin-bottom: 15px; }
        .breadcrumb a { color: #0ff; text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }
        .file-content { 
            background: #111; 
            padding: 20px; 
            border: 1px solid #0f0;
            margin-top: 20px;
        }
        .logout { float: right; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>📁 ZeroShell v1.0</h1>
                <div class="current-dir">📍 <?php echo htmlspecialchars($dir); ?></div>
            </div>
            <a href="?logout" class="btn danger logout">🚪 Logout</a>
        </div>
        
        <!-- Breadcrumb navigation -->
        <div class="breadcrumb">
            <?php
            $parts = explode('/', trim($dir, '/'));
            $current_path = '';
            echo '<a href="?dir=.">🏠 Root</a> / ';
            foreach ($parts as $part) {
                if ($part) {
                    $current_path .= ($current_path ? '/' : '') . $part;
                    echo '<a href="?dir=' . urlencode($current_path) . '">' . htmlspecialchars($part) . '</a> / ';
                }
            }
            ?>
        </div>
        
        <!-- Upload form -->
        <div class="upload-box">
            <h3>📤 Upload File</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <input type="file" name="file" required>
                    <button type="submit" class="btn">Upload</button>
                </div>
            </form>
            
            <h3>📁 Create Folder</h3>
            <form method="POST" action="?dir=<?php echo urlencode($dir); ?>&action=mkdir">
                <div class="form-group">
                    <input type="text" name="dirname" placeholder="Folder name" required>
                    <button type="submit" class="btn">Create</button>
                </div>
            </form>
        </div>
        
        <!-- File listing -->
        <table class="file-table">
            <thead>
                <tr>
                    <th width="40%">Name</th>
                    <th width="15%">Size</th>
                    <th width="20%">Modified</th>
                    <th width="25%">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Parent directory link
                if ($dir != '.' && $dir != '/') {
                    $parent = dirname($dir);
                    echo '<tr>
                        <td><span class="folder-icon">📁</span> <a href="?dir=' . urlencode($parent) . '">.. (Parent)</a></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>';
                }
                
                // List directories
                $items = scandir($dir);
                foreach ($items as $item) {
                    if ($item == '.' || $item == '..') continue;
                    
                    $item_path = $dir . '/' . $item;
                    $is_dir = is_dir($item_path);
                    $size = $is_dir ? '-' : formatSize(filesize($item_path));
                    $modified = date('Y-m-d H:i:s', filemtime($item_path));
                    $icon = $is_dir ? '📁' : '📄';
                    
                    echo '<tr>
                        <td>';
                    
                    if ($is_dir) {
                        echo '<span class="folder-icon">' . $icon . '</span> ';
                        echo '<a href="?dir=' . urlencode($item_path) . '">' . htmlspecialchars($item) . '</a>';
                    } else {
                        echo '<span class="file-icon">' . $icon . '</span> ';
                        echo '<a href="?dir=' . urlencode($dir) . '&view=' . urlencode($item) . '">' . htmlspecialchars($item) . '</a>';
                    }
                    
                    echo '</td>
                        <td>' . $size . '</td>
                        <td>' . $modified . '</td>
                        <td class="actions">';
                    
                    if ($is_dir) {
                        echo '<a href="?dir=' . urlencode($dir) . '&action=rename&target=' . urlencode($item) . '" class="btn">Rename</a>';
                        echo '<a href="?dir=' . urlencode($dir) . '&action=delete&target=' . urlencode($item) . '" class="btn danger" onclick="return confirm(\'Delete folder?\')">Delete</a>';
                    } else {
                        echo '<a href="?dir=' . urlencode($dir) . '&action=edit&target=' . urlencode($item) . '" class="btn">Edit</a>';
                        echo '<a href="?dir=' . urlencode($dir) . '&action=rename&target=' . urlencode($item) . '" class="btn">Rename</a>';
                        echo '<a href="?dir=' . urlencode($dir) . '&action=delete&target=' . urlencode($item) . '" class="btn danger" onclick="return confirm(\'Delete file?\')">Delete</a>';
                        echo '<a href="' . htmlspecialchars($item_path) . '" class="btn" target="_blank">View</a>';
                    }
                    
                    echo '</td></tr>';
                }
                ?>
            </tbody>
        </table>
        
        <!-- File editor or rename form -->
        <?php
        if (isset($_GET['view']) && is_file($dir . '/' . $_GET['view'])) {
            $file = $_GET['view'];
            $file_path = $dir . '/' . $file;
            $content = htmlspecialchars(file_get_contents($file_path));
            
            echo '<div class="file-content">
                <h3>✏️ Editing: ' . htmlspecialchars($file) . '</h3>
                <form method="POST" action="?dir=' . urlencode($dir) . '&action=edit&target=' . urlencode($file) . '">
                    <textarea name="content">' . $content . '</textarea><br>
                    <button type="submit" class="btn">Save</button>
                    <a href="?dir=' . urlencode($dir) . '" class="btn">Cancel</a>
                </form>
            </div>';
        } elseif (isset($_GET['action']) && $_GET['action'] == 'rename' && isset($_GET['target'])) {
            $target = $_GET['target'];
            echo '<div class="file-content">
                <h3>✏️ Rename: ' . htmlspecialchars($target) . '</h3>
                <form method="POST" action="?dir=' . urlencode($dir) . '&action=rename&target=' . urlencode($target) . '">
                    <div class="form-group">
                        <input type="text" name="newname" value="' . htmlspecialchars($target) . '" required><br><br>
                        <button type="submit" class="btn">Rename</button>
                        <a href="?dir=' . urlencode($dir) . '" class="btn">Cancel</a>
                    </div>
                </form>
            </div>';
        }
        ?>
        
        <!-- System info -->
        <div style="margin-top: 30px; color: #888; font-size: 12px;">
            <p>Server: <?php echo $_SERVER['SERVER_SOFTWARE']; ?> | PHP: <?php echo phpversion(); ?> | User: <?php echo get_current_user(); ?></p>
            <p>Disk Free: <?php echo formatSize(disk_free_space($dir)); ?> | Disk Total: <?php echo formatSize(disk_total_space($dir)); ?></p>
        </div>
    </div>
    
    <script>
        // Confirm before delete
        document.addEventListener('DOMContentLoaded', function() {
            var deleteLinks = document.querySelectorAll('.danger');
            deleteLinks.forEach(function(link) {
                link.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>

<?php
// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?');
    exit;
}
?>