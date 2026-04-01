<?php
// ======================================================================
// FORUM404 - Admin Panel (asisten.php)
// FULL VERSION - Manage Settings, Ranks, Users, Bans
// FIXED: Rank change hanya untuk 1 user (tidak semua user)
// FIXED: Ban/Unban dengan benar
// ======================================================================

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('ADMIN_PASSWORD', 'admin123'); // GANTI PASSWORD INI!
define('DATA_DIR', __DIR__ . '/data/');

// Buat folder data jika belum ada
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

function loadData($file) {
    $path = DATA_DIR . $file . '.json';
    if (!file_exists($path)) return [];
    $content = file_get_contents($path);
    return $content ? json_decode($content, true) : [];
}

function saveData($file, $data) {
    $path = DATA_DIR . $file . '.json';
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        // Perpanjang session admin
        setcookie(session_name(), session_id(), time() + 60*60*24*30, '/');
    }
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Login - FORUM404</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                background: #0a0a0a;
                color: #e0e0e0;
                font-family: Arial, sans-serif;
                height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            .login-container {
                background: #1a1a1a;
                border: 1px solid #2a2a2a;
                padding: 30px;
                width: 350px;
                border-radius: 5px;
            }
            h2 {
                color: #7289da;
                margin-bottom: 20px;
                text-align: center;
            }
            .form-group {
                margin-bottom: 15px;
            }
            input {
                width: 100%;
                padding: 10px;
                background: #2a2a2a;
                border: 1px solid #3a3a3a;
                color: #fff;
                border-radius: 3px;
            }
            button {
                width: 100%;
                padding: 10px;
                background: #7289da;
                border: none;
                color: white;
                border-radius: 3px;
                cursor: pointer;
                font-weight: bold;
            }
            button:hover {
                background: #5f73b3;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h2>Admin Login</h2>
            <form method="POST">
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="admin_login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: asisten.php');
    exit;
}

// Load data
$users = loadData('users');
$threads = loadData('threads');
$categories = loadData('categories');
$settings = loadData('settings');
$ranks = loadData('ranks');
$bans = loadData('bans');

$msg = '';
$msg_type = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update settings
    if (isset($_POST['update_settings'])) {
        $settings['logo_url'] = $_POST['logo_url'];
        $settings['banner_url'] = $_POST['banner_url'];
        $settings['rules'] = $_POST['rules'];
        $settings['temp_ads'] = $_POST['temp_ads']; // HTML banner/iklan
        
        // Link untuk announcement banner
        $settings['hackingnews_link'] = $_POST['hackingnews_link'] ?? 'https://whatsapp.com/channel/0029Vb7aP7pDp2Q6DPSgzw04';
        $settings['telegram_link'] = $_POST['telegram_link'] ?? 'https://t.me/forum404in';
        
        saveData('settings', $settings);
        $msg = 'Settings updated successfully';
        $msg_type = 'success';
    }
    
    // Update ranks
    if (isset($_POST['update_ranks'])) {
        foreach ($ranks as $key => $rank) {
            if (isset($_POST['icon_' . $key])) {
                $ranks[$key]['icon'] = $_POST['icon_' . $key];
            }
        }
        saveData('ranks', $ranks);
        $msg = 'Rank icons updated';
        $msg_type = 'success';
    }
    
    // Add new rank
    if (isset($_POST['add_rank'])) {
        $key = preg_replace('/[^a-z0-9_]/', '', strtolower($_POST['rank_key']));
        $ranks[$key] = [
            'name' => $_POST['rank_name'],
            'icon' => $_POST['rank_icon']
        ];
        saveData('ranks', $ranks);
        $msg = 'New rank "' . $_POST['rank_name'] . '" added';
        $msg_type = 'success';
    }
    
    // Delete rank
    if (isset($_POST['delete_rank'])) {
        $key = $_POST['rank_key'];
        if ($key !== 'member' && $key !== 'admin' && $key !== 'owner') {
            unset($ranks[$key]);
            saveData('ranks', $ranks);
            $msg = 'Rank deleted';
            $msg_type = 'success';
        } else {
            $msg = 'Cannot delete default ranks';
            $msg_type = 'error';
        }
    }
    
    // BAN USER - FIXED
    if (isset($_POST['ban_user'])) {
        $user_id = $_POST['user_id'];
        $reason = $_POST['reason'] ?? 'No reason';
        
        // Cek apakah user sudah di-ban
        $already_banned = false;
        foreach ($bans as $b) {
            if ($b['user_id'] == $user_id) {
                $already_banned = true;
                break;
            }
        }
        
        if (!$already_banned) {
            $bans[] = [
                'user_id' => $user_id,
                'reason' => $reason,
                'banned_at' => time(),
                'banned_by' => 'admin'
            ];
            saveData('bans', $bans);
            $msg = 'User banned successfully';
            $msg_type = 'success';
        } else {
            $msg = 'User already banned';
            $msg_type = 'error';
        }
    }
    
    // UNBAN USER - FIXED
    if (isset($_POST['unban_user'])) {
        $user_id = $_POST['user_id'];
        $new_bans = [];
        
        foreach ($bans as $b) {
            if ($b['user_id'] != $user_id) {
                $new_bans[] = $b;
            }
        }
        
        $bans = $new_bans;
        saveData('bans', $bans);
        $msg = 'User unbanned successfully';
        $msg_type = 'success';
    }
    
    // CHANGE USER RANK - FIXED (HANYA 1 USER YANG BERUBAH)
    if (isset($_POST['set_rank'])) {
        $user_id = $_POST['user_id'];
        $new_rank = $_POST['rank'];
        
        // Loop dengan index, bukan reference
        for ($i = 0; $i < count($users); $i++) {
            if ($users[$i]['id'] == $user_id) {
                $users[$i]['rank'] = $new_rank;
                break;
            }
        }
        
        saveData('users', $users);
        $msg = 'User rank updated successfully';
        $msg_type = 'success';
    }
    
    // DELETE THREAD - FIXED
    if (isset($_POST['delete_thread'])) {
        $thread_id = $_POST['thread_id'];
        $new_threads = [];
        
        foreach ($threads as $t) {
            if ($t['id'] != $thread_id) {
                $new_threads[] = $t;
            }
        }
        
        $threads = $new_threads;
        saveData('threads', $threads);
        $msg = 'Thread deleted successfully';
        $msg_type = 'success';
    }
}

// Get banned user IDs
$banned_ids = [];
foreach ($bans as $b) {
    $banned_ids[] = $b['user_id'];
}

// Sort users by ID
usort($users, fn($a, $b) => $a['id'] - $b['id']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - FORUM404</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0a0a0a;
            color: #e0e0e0;
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: #1a1a1a;
            border: 1px solid #2a2a2a;
            padding: 15px 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 5px;
        }
        .header h1 {
            color: #7289da;
            font-size: 24px;
        }
        .header h1 i {
            color: #ffd700;
        }
        .header a {
            color: #e0e0e0;
            text-decoration: none;
            margin-left: 15px;
            padding: 5px 10px;
            background: #2a2a2a;
            border: 1px solid #3a3a3a;
            border-radius: 3px;
        }
        .header a:hover {
            background: #3a3a3a;
            color: #7289da;
        }
        .section {
            background: #1a1a1a;
            border: 1px solid #2a2a2a;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .section h2 {
            color: #7289da;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #2a2a2a;
        }
        .section h2 i {
            margin-right: 8px;
        }
        .section h3 {
            color: #e0e0e0;
            margin: 15px 0 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #ccc;
            font-size: 13px;
        }
        input, textarea, select {
            width: 100%;
            padding: 8px 10px;
            background: #2a2a2a;
            border: 1px solid #3a3a3a;
            color: #fff;
            border-radius: 3px;
        }
        textarea {
            font-family: monospace;
        }
        button {
            padding: 8px 15px;
            background: #7289da;
            border: none;
            color: white;
            border-radius: 3px;
            cursor: pointer;
            margin-right: 5px;
        }
        button:hover {
            background: #5f73b3;
        }
        button.danger {
            background: #f44;
        }
        button.danger:hover {
            background: #d33;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .msg {
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 3px;
        }
        .msg.success {
            background: #1a2a1a;
            border: 1px solid #4caf50;
            color: #4caf50;
        }
        .msg.error {
            background: #2a1a1a;
            border: 1px solid #f44;
            color: #f44;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid #2a2a2a;
            text-align: left;
        }
        th {
            background: #2a2a2a;
            color: #7289da;
        }
        tr:hover {
            background: #2a2a2a;
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            vertical-align: middle;
        }
        .rank-icon-preview {
            width: 24px;
            height: 24px;
            vertical-align: middle;
            margin-left: 5px;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge.banned {
            background: #f44;
            color: white;
        }
        .badge.active {
            background: #2a2a2a;
            color: #ccc;
        }
        .inline-form {
            display: inline-block;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .preview-box {
            background: #2a2a2a;
            border: 1px solid #3a3a3a;
            padding: 15px;
            margin-top: 10px;
            border-radius: 3px;
        }
        .preview-box img {
            max-width: 100%;
            max-height: 100px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-crown"></i> FORUM404 Admin Panel</h1>
            <div>
                <a href="index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Forum</a>
                <a href="?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php if ($msg): ?>
        <div class="msg <?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        
        <!-- STATISTICS -->
        <div class="grid-3" style="margin-bottom:20px;">
            <div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:15px; text-align:center; border-radius:5px;">
                <div style="font-size:28px; color:#7289da;"><?= count($users) ?></div>
                <div>Total Users</div>
            </div>
            <div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:15px; text-align:center; border-radius:5px;">
                <div style="font-size:28px; color:#7289da;"><?= count($threads) ?></div>
                <div>Total Threads</div>
            </div>
            <div style="background:#1a1a1a; border:1px solid #2a2a2a; padding:15px; text-align:center; border-radius:5px;">
                <div style="font-size:28px; color:#7289da;"><?= count($bans) ?></div>
                <div>Banned Users</div>
            </div>
        </div>
        
        <!-- SETTINGS -->
        <div class="section">
            <h2><i class="fas fa-cog"></i> Forum Settings</h2>
            <form method="POST">
                <div class="grid-2">
                    <div>
                        <div class="form-group">
                            <label>Logo URL</label>
                            <input type="url" name="logo_url" value="<?= htmlspecialchars($settings['logo_url'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Banner URL</label>
                            <input type="url" name="banner_url" value="<?= htmlspecialchars($settings['banner_url'] ?? '') ?>">
                        </div>
                    </div>
                    <div>
                        <div class="form-group">
                            <label>Temporary Ads / Banner (HTML allowed)</label>
                            <textarea name="temp_ads" rows="4" placeholder="Contoh: &lt;a href='https://link.com'&gt;&lt;img src='https://image.url/gif.gif'&gt;&lt;/a&gt;"><?= htmlspecialchars($settings['temp_ads'] ?? '') ?></textarea>
                            <small style="color:#888;">Boleh pakai HTML, gambar, GIF, dll. Ini akan tampil di bagian Temporary Advertisements di halaman utama</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Forum Rules</label>
                    <textarea name="rules" rows="6"><?= htmlspecialchars($settings['rules'] ?? '') ?></textarea>
                </div>
                
                <h3 style="margin-top:20px;">Announcement Banners (di bawah Temporary Ads)</h3>
                <div class="grid-2">
                    <div class="form-group">
                        <label>HackingNews Channel Link</label>
                        <input type="url" name="hackingnews_link" value="<?= htmlspecialchars($settings['hackingnews_link'] ?? 'https://whatsapp.com/channel/0029Vb7aP7pDp2Q6DPSgzw04') ?>">
                    </div>
                    <div class="form-group">
                        <label>Telegram Channel Link</label>
                        <input type="url" name="telegram_link" value="<?= htmlspecialchars($settings['telegram_link'] ?? 'https://t.me/forum404in') ?>">
                    </div>
                </div>
                
                <!-- Preview Banner -->
                <?php if (!empty($settings['temp_ads'])): ?>
                <div class="preview-box">
                    <strong>Preview Banner Saat Ini:</strong><br>
                    <div style="margin-top:10px; padding:10px; background:#111; border:1px solid #333; text-align:center;">
                        <?= $settings['temp_ads'] ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <button type="submit" name="update_settings" style="margin-top:15px;"><i class="fas fa-save"></i> Save Settings</button>
            </form>
        </div>
        
        <!-- RANK MANAGEMENT -->
        <div class="section">
            <h2><i class="fas fa-crown"></i> Rank Management</h2>
            
            <h3>Edit Existing Ranks</h3>
            <form method="POST">
                <table>
                    <tr>
                        <th>Rank</th>
                        <th>Icon URL</th>
                        <th>Preview</th>
                    </tr>
                    <?php foreach ($ranks as $key => $rank): ?>
                    <tr>
                        <td><?= htmlspecialchars($rank['name']) ?> (<?= $key ?>)</td>
                        <td>
                            <input type="url" name="icon_<?= $key ?>" value="<?= htmlspecialchars($rank['icon']) ?>" style="width:100%;">
                        </td>
                        <td>
                            <img src="<?= htmlspecialchars($rank['icon']) ?>" class="rank-icon-preview" onerror="this.src='https://via.placeholder.com/24'">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <button type="submit" name="update_ranks" style="margin-top:15px;"><i class="fas fa-sync-alt"></i> Update All Rank Icons</button>
            </form>
            
            <h3 style="margin-top:30px;">Add New Rank</h3>
            <form method="POST" style="max-width:500px;">
                <div class="grid-2">
                    <div>
                        <div class="form-group">
                            <label>Rank Key (unique, lowercase, no spaces)</label>
                            <input type="text" name="rank_key" required pattern="[a-z0-9_]+" title="Only lowercase letters, numbers, and underscore">
                        </div>
                        <div class="form-group">
                            <label>Rank Name</label>
                            <input type="text" name="rank_name" required>
                        </div>
                    </div>
                    <div>
                        <div class="form-group">
                            <label>Rank Icon URL</label>
                            <input type="url" name="rank_icon" required>
                        </div>
                    </div>
                </div>
                <button type="submit" name="add_rank"><i class="fas fa-plus"></i> Add New Rank</button>
            </form>
        </div>
        
        <!-- USER MANAGEMENT -->
        <div class="section">
            <h2><i class="fas fa-users"></i> User Management</h2>
            
            <table>
                <tr>
                    <th>ID</th>
                    <th>Avatar</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Rank</th>
                    <th>Posts</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($users as $u): 
                    $isBanned = in_array($u['id'], $banned_ids);
                ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><img src="<?= htmlspecialchars($u['avatar']) ?>" class="user-avatar" onerror="this.src='https://via.placeholder.com/32'"></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <select name="rank" style="width:100px;">
                                <?php foreach ($ranks as $key => $r): ?>
                                <option value="<?= $key ?>" <?= $u['rank'] == $key ? 'selected' : '' ?>><?= $r['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="set_rank" style="padding:3px 8px;">Set</button>
                        </form>
                    </td>
                    <td><?= $u['posts_count'] ?></td>
                    <td>
                        <?php if ($isBanned): ?>
                        <span class="badge banned">BANNED</span>
                        <?php else: ?>
                        <span class="badge active">Active</span>
                        <?php endif; ?>
                    </td>
                    <td class="action-buttons">
                        <?php if ($isBanned): ?>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" name="unban_user" class="danger" style="padding:3px 8px;"><i class="fas fa-check"></i> Unban</button>
                        </form>
                        <?php else: ?>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <input type="text" name="reason" placeholder="Reason" style="width:100px; padding:3px;">
                            <button type="submit" name="ban_user" class="danger" style="padding:3px 8px;"><i class="fas fa-ban"></i> Ban</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- THREAD MANAGEMENT -->
        <div class="section">
            <h2><i class="fas fa-file-alt"></i> Thread Management</h2>
            
            <table>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Replies</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
                <?php 
                $recent_threads = array_slice(array_reverse($threads), 0, 20);
                foreach ($recent_threads as $t):
                ?>
                <tr>
                    <td><?= $t['id'] ?></td>
                    <td><?= htmlspecialchars(substr($t['title'], 0, 30)) ?><?= strlen($t['title']) > 30 ? '...' : '' ?></td>
                    <td><?= htmlspecialchars($t['username']) ?></td>
                    <td>
                        <?php 
                        foreach ($categories as $c) {
                            if ($c['id'] == $t['category']) {
                                echo $c['name'];
                                break;
                            }
                        }
                        ?>
                    </td>
                    <td><?= count($t['replies']) ?></td>
                    <td><?= date('Y-m-d H:i', $t['created_at']) ?></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                            <button type="submit" name="delete_thread" class="danger" onclick="return confirm('Delete this thread?')"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        
        <!-- SYSTEM INFO -->
        <div class="section">
            <h2><i class="fas fa-info-circle"></i> System Information</h2>
            <div class="grid-2">
                <div>
                    <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                    <p><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></p>
                </div>
                <div>
                    <p><strong>Data Directory:</strong> <?= DATA_DIR ?></p>
                    <p><strong>Total Files:</strong> <?= count(glob(DATA_DIR . '*.json')) ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>