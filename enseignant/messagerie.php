<?php
/**
 * Messagerie Enseignant (Chat Style)
 * IUA Vacations v3.0
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole(['enseignant']);

$pageTitle = 'Messagerie';
$currentPage = 'messagerie';

// Traitement API AJAX
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');
    $chatUserId = intval($_GET['chat_with'] ?? 0);
    if ($chatUserId > 0) {
        // Marquer lus
        executeQuery("UPDATE messages SET lu = 1, lu_at = NOW() WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0", [$chatUserId, $currentUser['id']]);
        
        $conversation = executeQuery("
            SELECT m.*, exp.nom AS exp_nom, exp.prenom AS exp_prenom, exp.role AS exp_role
            FROM messages m 
            JOIN users exp ON m.expediteur_id = exp.id
            WHERE (m.expediteur_id = ? AND m.destinataire_id = ?)
               OR (m.expediteur_id = ? AND m.destinataire_id = ?)
            ORDER BY m.created_at ASC
        ", [$currentUser['id'], $chatUserId, $chatUserId, $currentUser['id']])->fetchAll();
        
        $html = '';
        foreach($conversation as $msg) {
            $isMe = ($msg['expediteur_id'] == $currentUser['id']);
            $time = date('H:i', strtotime($msg['created_at']));
            $status = '';
            if ($isMe) {
                if ($msg['lu']) {
                    $status = '<i class="fas fa-check-double" style="color:#34b7f1;font-size:10px;"></i>';
                } else {
                    $status = '<i class="fas fa-check" style="color:#aaa;font-size:10px;"></i>';
                }
            }
            
            $html .= '<div class="chat-message ' . ($isMe ? 'sent' : 'received') . '">';
            $html .= '<div class="chat-bubble">';
            if (!empty($msg['sujet']) && $msg['sujet'] !== 'Message') {
                $html .= '<div style="font-weight:bold;font-size:12px;margin-bottom:4px;opacity:0.8;">' . htmlspecialchars($msg['sujet']) . '</div>';
            }
            $html .= nl2br(htmlspecialchars($msg['contenu']));
            $html .= '<div class="chat-time">' . $time . ' ' . $status . '</div>';
            $html .= '</div></div>';
        }
        echo json_encode(['html' => $html]);
    }
    exit;
}

// Envoi classique ou AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $destId = intval($_POST['destinataire_id']);
    $sujet = cleanInput($_POST['sujet'] ?? 'Message');
    $contenu = trim($_POST['contenu'] ?? '');
    
    if ($destId > 0 && !empty($contenu)) {
        executeQuery("INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu) VALUES (?, ?, ?, ?)",
            [$currentUser['id'], $destId, $sujet, $contenu]);
            
        // Notifier si on n'est pas en train de chater activement (pas de push, mais juste notification DB)
        $titreNotif = "Nouveau message de " . $currentUser['prenom'];
        executeQuery("INSERT INTO notifications (user_id, type, titre, contenu, lien) VALUES (?, ?, ?, ?, ?)",
            [$destId, 'info', $titreNotif, substr($contenu, 0, 50).'...', 'enseignant/messagerie.php?chat_with=' . $currentUser['id']]);
            
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true]);
            exit;
        }
        
        setFlashMessage('success', 'Message envoyé !');
        header('Location: ' . BASE_URL . 'enseignant/messagerie.php?chat_with=' . $destId);
        exit;
    }
}

// Récupération des contacts pour la barre latérale
$contacts = executeQuery("
    SELECT u.id, u.nom, u.prenom, u.role,
           MAX(m.created_at) as last_msg_time,
           SUM(CASE WHEN m.destinataire_id = ? AND m.lu = 0 THEN 1 ELSE 0 END) as unread
    FROM users u
    JOIN messages m ON (m.expediteur_id = u.id AND m.destinataire_id = ?) OR (m.destinataire_id = u.id AND m.expediteur_id = ?)
    GROUP BY u.id, u.nom, u.prenom, u.role
    ORDER BY last_msg_time DESC
", [$currentUser['id'], $currentUser['id'], $currentUser['id']])->fetchAll();

$chatUserId = intval($_GET['chat_with'] ?? ($contacts[0]['id'] ?? 0));
$chatUser = null;

if ($chatUserId > 0) {
    $chatUser = executeQuery("SELECT id, nom, prenom, role FROM users WHERE id = ?", [$chatUserId])->fetch();
}

$allUsers = executeQuery("SELECT id, nom, prenom, role FROM users WHERE id != ? AND statut = 'actif' ORDER BY role, nom", [$currentUser['id']])->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<style>
/* Chat Styles */
.chat-layout { display: flex; height: 600px; background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-top: 20px; }
.chat-sidebar { width: 300px; background: var(--surface); border-right: 1px solid var(--border); display: flex; flex-direction: column; }
.chat-sidebar-header { padding: 15px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
.chat-contacts { flex: 1; overflow-y: auto; }
.chat-contact { padding: 15px 20px; border-bottom: 1px solid var(--border-light); display: flex; align-items: center; gap: 15px; cursor: pointer; transition: background 0.2s; text-decoration: none; color: inherit; }
.chat-contact:hover { background: var(--bg); }
.chat-contact.active { background: #ebf8ff; border-left: 4px solid var(--primary); }
.chat-avatar { width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 16px; flex-shrink:0; }
.chat-contact-info { flex: 1; overflow: hidden; }
.chat-contact-name { font-weight: 600; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; justify-content: space-between; }
.chat-contact-role { font-size: 12px; color: var(--text-muted); }
.chat-badge { background: var(--danger); color: white; font-size: 11px; font-weight: bold; padding: 2px 6px; border-radius: 10px; }

.chat-main { flex: 1; display: flex; flex-direction: column; background: #efeae2; position: relative; }
/* WhatsApp-like background */
.chat-main::before { content: ""; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-image: url('data:image/svg+xml;utf8,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><path d="M0 0h100v100H0z" fill="%23efeae2"/><path d="M10 10h10v10H10z" fill="rgba(0,0,0,0.03)"/></svg>'); opacity: 0.5; z-index: 0; }
.chat-header { position: relative; z-index: 1; padding: 15px 25px; background: var(--surface); border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 15px; }
.chat-messages { position: relative; z-index: 1; flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 10px; scroll-behavior: smooth; }
.chat-message { display: flex; flex-direction: column; max-width: 75%; }
.chat-message.sent { align-self: flex-end; }
.chat-message.received { align-self: flex-start; }
.chat-bubble { padding: 8px 12px; border-radius: 8px; font-size: 14px; line-height: 1.4; position: relative; box-shadow: 0 1px 1px rgba(0,0,0,0.1); }
.chat-message.sent .chat-bubble { background: #dcf8c6; border-top-right-radius: 0; }
.chat-message.received .chat-bubble { background: white; border-top-left-radius: 0; }
.chat-time { font-size: 10px; color: #777; text-align: right; margin-top: 4px; display: flex; align-items: center; justify-content: flex-end; gap: 4px; }
.chat-input-area { position: relative; z-index: 1; padding: 15px 20px; background: #f0f0f0; display: flex; gap: 10px; align-items: center; }
.chat-input { flex: 1; border: none; padding: 12px 20px; border-radius: 20px; outline: none; font-size: 14px; }
.chat-send-btn { background: var(--primary); color: white; width: 40px; height: 40px; border-radius: 50%; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.2s; }
.chat-send-btn:hover { background: #2A9BD4; }
</style>

<div class="page-header">
    <div>
        <h1><i class="fab fa-whatsapp" style="color:#25D366;margin-right:10px;"></i>Messagerie Chat</h1>
        <p class="breadcrumb"><a href="<?= BASE_URL ?>enseignant/dashboard.php">Dashboard</a> / Messagerie</p>
    </div>
    <button class="btn btn-primary" data-modal="modalNewMessage"><i class="fas fa-plus"></i> Nouveau Chat</button>
</div>

<div class="chat-layout">
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            <h3 style="font-size:16px;font-weight:700;"><i class="fas fa-comments"></i> Discussions</h3>
        </div>
        <div class="chat-contacts">
            <?php if(empty($contacts)): ?>
                <div style="padding:20px;text-align:center;color:var(--text-muted);">Aucune discussion</div>
            <?php else: foreach($contacts as $c): ?>
                <a href="?chat_with=<?= $c['id'] ?>" class="chat-contact <?= ($chatUserId == $c['id']) ? 'active' : '' ?>">
                    <div class="chat-avatar" style="background:<?= getRoleColor($c['role']) ?>">
                        <?= strtoupper(substr($c['prenom'], 0, 1) . substr($c['nom'], 0, 1)) ?>
                    </div>
                    <div class="chat-contact-info">
                        <div class="chat-contact-name">
                            <?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?>
                            <?php if($c['unread'] > 0): ?><span class="chat-badge"><?= $c['unread'] ?></span><?php endif; ?>
                        </div>
                        <div class="chat-contact-role"><?= getRoleLabel($c['role']) ?></div>
                    </div>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>
    
    <div class="chat-main">
        <?php if($chatUser): ?>
            <div class="chat-header">
                <div class="chat-avatar" style="background:<?= getRoleColor($chatUser['role']) ?>">
                    <?= strtoupper(substr($chatUser['prenom'], 0, 1) . substr($chatUser['nom'], 0, 1)) ?>
                </div>
                <div>
                    <h3 style="font-size:16px;font-weight:700;margin:0;"><?= htmlspecialchars($chatUser['prenom'] . ' ' . $chatUser['nom']) ?></h3>
                    <div style="font-size:12px;color:var(--text-muted);"><?= getRoleLabel($chatUser['role']) ?></div>
                </div>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <!-- Messages load here via AJAX -->
            </div>
            
            <form class="chat-input-area" id="chatForm">
                <input type="hidden" name="send_message" value="1">
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="destinataire_id" value="<?= $chatUserId ?>">
                <input type="hidden" name="sujet" value="Message">
                <input type="text" name="contenu" id="chatInput" class="chat-input" placeholder="Écrivez un message..." required autocomplete="off">
                <button type="submit" class="chat-send-btn"><i class="fas fa-paper-plane"></i></button>
            </form>
            
            <script>
            const chatMessages = document.getElementById('chatMessages');
            const chatForm = document.getElementById('chatForm');
            const chatInput = document.getElementById('chatInput');
            
            function loadMessages() {
                fetch('?chat_with=<?= $chatUserId ?>&ajax=1')
                    .then(r => r.json())
                    .then(data => {
                        const isAtBottom = chatMessages.scrollHeight - chatMessages.scrollTop <= chatMessages.clientHeight + 50;
                        chatMessages.innerHTML = data.html;
                        if (isAtBottom) {
                            chatMessages.scrollTop = chatMessages.scrollHeight;
                        }
                    });
            }
            
            // Load initially and scroll
            fetch('?chat_with=<?= $chatUserId ?>&ajax=1')
                .then(r => r.json())
                .then(data => {
                    chatMessages.innerHTML = data.html;
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                });
            
            // Poll every 3 seconds
            setInterval(loadMessages, 3000);
            
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const text = chatInput.value.trim();
                if(!text) return;
                
                const formData = new FormData(chatForm);
                chatInput.value = ''; // clear immediately
                
                fetch('', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(res => {
                        if(res.success) {
                            loadMessages();
                            setTimeout(() => { chatMessages.scrollTop = chatMessages.scrollHeight; }, 100);
                        }
                    });
            });
            </script>
        <?php else: ?>
            <div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);flex-direction:column;">
                <i class="fab fa-whatsapp" style="font-size:64px;opacity:0.2;margin-bottom:20px;"></i>
                <p>Sélectionnez une discussion pour commencer à discuter</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Nouvelle Discussion -->
<div class="modal-overlay" id="modalNewMessage">
    <div class="modal">
        <div class="modal-header"><h3><i class="fas fa-comment-dots" style="color:var(--primary);margin-right:8px;"></i> Nouvelle discussion</h3><button class="modal-close"><i class="fas fa-times"></i></button></div>
        <form method="POST">
            <input type="hidden" name="send_message" value="1">
            <div class="modal-body">
                <div class="form-group">
                    <label>Destinataire <span class="required">*</span></label>
                    <select name="destinataire_id" class="form-control" required><option value="">— Sélectionner —</option>
                    <?php foreach ($allUsers as $u): ?><option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?> (<?= getRoleLabel($u['role']) ?>)</option><?php endforeach; ?></select>
                </div>
                <div class="form-group"><label>Message <span class="required">*</span></label><textarea name="contenu" class="form-control" rows="4" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" data-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer</button></div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
