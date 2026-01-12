<?php
// ============================================
// Telegram Earning Bot - Webhook Version
// For moneystep.com Docker Service
// ============================================

// Bot configuration from environment variables
$BOT_TOKEN = getenv('BOT_TOKEN') ?: 'Place_Your_Token_Here';
$API_URL = 'https://api.telegram.org/bot' . $BOT_TOKEN . '/';
$USERS_FILE = 'users.json';
$VIP_FILE = 'vip_data.json';
$ERROR_LOG = 'error.log';
$WITHDRAW_FILE = 'withdraw_requests.json';
$ACTIVATION_CODES_FILE = 'activation_codes.json';

// Parse admin IDs from environment
$admin_ids_str = getenv('ADMIN_IDS') ?: '';
$ADMIN_IDS = $admin_ids_str ? explode(',', $admin_ids_str) : [];

// Bot settings with defaults
$WITHDRAW_MIN = (int)(getenv('WITHDRAW_MIN') ?: 100);
$EARN_AMOUNT = (int)(getenv('EARN_AMOUNT') ?: 10);
$EARN_COOLDOWN = (int)(getenv('EARN_COOLDOWN') ?: 60);
$REFERRAL_BONUS = (int)(getenv('REFERRAL_BONUS') ?: 50);
$VIP_BASIC_COST = (int)(getenv('VIP_BASIC_COST') ?: 1000);
$VIP_PREMIUM_COST = (int)(getenv('VIP_PREMIUM_COST') ?: 5000);
$VIP_PRO_COST = (int)(getenv('VIP_PRO_COST') ?: 10000);

// ============================================
// ERROR LOGGING FUNCTIONS
// ============================================

/**
 * Log errors to error.log file
 */
function logError($message) {
    global $ERROR_LOG;
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message\n";
    file_put_contents($ERROR_LOG, $log_message, FILE_APPEND);
    error_log($log_message);
}

// ============================================
// DATA MANAGEMENT FUNCTIONS
// ============================================

/**
 * Load users data from JSON file
 */
function loadUsers() {
    global $USERS_FILE;
    try {
        if (!file_exists($USERS_FILE)) {
            // Create initial users file with empty array
            $initial_data = json_encode([], JSON_PRETTY_PRINT);
            file_put_contents($USERS_FILE, $initial_data);
            return [];
        }
        
        $content = file_get_contents($USERS_FILE);
        if ($content === false) {
            logError("Failed to read users file");
            return [];
        }
        
        $users = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            logError("JSON decode error in users file: " . json_last_error_msg());
            return [];
        }
        
        return is_array($users) ? $users : [];
    } catch (Exception $e) {
        logError("Load users failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Save users data to JSON file
 */
function saveUsers($users) {
    global $USERS_FILE;
    try {
        $json_data = json_encode($users, JSON_PRETTY_PRINT);
        if (file_put_contents($USERS_FILE, $json_data) === false) {
            logError("Failed to write to users file");
            return false;
        }
        return true;
    } catch (Exception $e) {
        logError("Save users failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Load VIP data from JSON file
 */
function loadVIPData() {
    global $VIP_FILE;
    try {
        if (!file_exists($VIP_FILE)) {
            $initial_data = [
                'vip_users' => [],
                'payments' => [],
                'reminders_sent' => []
            ];
            file_put_contents($VIP_FILE, json_encode($initial_data, JSON_PRETTY_PRINT));
            return $initial_data;
        }
        
        $content = file_get_contents($VIP_FILE);
        $data = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            logError("JSON decode error in VIP file: " . json_last_error_msg());
            return ['vip_users' => [], 'payments' => [], 'reminders_sent' => []];
        }
        
        // Ensure all required keys exist
        if (!isset($data['vip_users'])) $data['vip_users'] = [];
        if (!isset($data['payments'])) $data['payments'] = [];
        if (!isset($data['reminders_sent'])) $data['reminders_sent'] = [];
        
        return $data;
    } catch (Exception $e) {
        logError("Load VIP data failed: " . $e->getMessage());
        return ['vip_users' => [], 'payments' => [], 'reminders_sent' => []];
    }
}

/**
 * Save VIP data to JSON file
 */
function saveVIPData($data) {
    global $VIP_FILE;
    try {
        $json_data = json_encode($data, JSON_PRETTY_PRINT);
        file_put_contents($VIP_FILE, $json_data);
        return true;
    } catch (Exception $e) {
        logError("Save VIP data failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Load withdrawal requests
 */
function loadWithdrawRequests() {
    global $WITHDRAW_FILE;
    try {
        if (!file_exists($WITHDRAW_FILE)) {
            file_put_contents($WITHDRAW_FILE, json_encode([], JSON_PRETTY_PRINT));
            return [];
        }
        
        $content = file_get_contents($WITHDRAW_FILE);
        $requests = json_decode($content, true);
        return is_array($requests) ? $requests : [];
    } catch (Exception $e) {
        logError("Load withdraw requests failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Save withdrawal requests
 */
function saveWithdrawRequests($requests) {
    global $WITHDRAW_FILE;
    try {
        file_put_contents($WITHDRAW_FILE, json_encode($requests, JSON_PRETTY_PRINT));
        return true;
    } catch (Exception $e) {
        logError("Save withdraw requests failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Load activation codes
 */
function loadActivationCodes() {
    global $ACTIVATION_CODES_FILE;
    try {
        if (!file_exists($ACTIVATION_CODES_FILE)) {
            // Create some sample activation codes
            $initial_codes = [
                'WELCOME100' => ['points' => 100, 'used' => false, 'max_uses' => 100],
                'VIP50' => ['points' => 50, 'used' => false, 'max_uses' => 50],
                'BONUS200' => ['points' => 200, 'used' => false, 'max_uses' => 25]
            ];
            file_put_contents($ACTIVATION_CODES_FILE, json_encode($initial_codes, JSON_PRETTY_PRINT));
            return $initial_codes;
        }
        
        $content = file_get_contents($ACTIVATION_CODES_FILE);
        $codes = json_decode($content, true);
        return is_array($codes) ? $codes : [];
    } catch (Exception $e) {
        logError("Load activation codes failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Save activation codes
 */
function saveActivationCodes($codes) {
    global $ACTIVATION_CODES_FILE;
    try {
        file_put_contents($ACTIVATION_CODES_FILE, json_encode($codes, JSON_PRETTY_PRINT));
        return true;
    } catch (Exception $e) {
        logError("Save activation codes failed: " . $e->getMessage());
        return false;
    }
}

// ============================================
// TELEGRAM API FUNCTIONS
// ============================================

/**
 * Make API request to Telegram
 */
function apiRequest($method, $params = []) {
    global $API_URL;
    try {
        $url = $API_URL . $method;
        $ch = curl_init($url);
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
            curl_close($ch);
            logError("CURL error in $method: $error_msg");
            return ['ok' => false, 'error' => $error_msg];
        }
        
        curl_close($ch);
        
        if ($http_code !== 200) {
            logError("HTTP $http_code in $method");
            return ['ok' => false, 'http_code' => $http_code];
        }
        
        $decoded_result = json_decode($result, true);
        if (!$decoded_result || !isset($decoded_result['ok'])) {
            logError("Invalid response from $method: $result");
            return ['ok' => false, 'raw_response' => $result];
        }
        
        return $decoded_result;
    } catch (Exception $e) {
        logError("API request $method failed: " . $e->getMessage());
        return ['ok' => false, 'exception' => $e->getMessage()];
    }
}

/**
 * Send message to user
 */
function sendMessage($chat_id, $text, $keyboard = null, $reply_to = null, $parse_mode = 'HTML') {
    try {
        $params = [
            'chat_id' => $chat_id,
            'text' => $text,
            'parse_mode' => $parse_mode,
            'disable_web_page_preview' => true
        ];
        
        if ($reply_to) {
            $params['reply_to_message_id'] = $reply_to;
        }
        
        if ($keyboard) {
            $params['reply_markup'] = json_encode([
                'inline_keyboard' => $keyboard
            ]);
        }
        
        return apiRequest('sendMessage', $params);
    } catch (Exception $e) {
        logError("Send message failed: " . $e->getMessage());
        return ['ok' => false];
    }
}

/**
 * Answer callback query
 */
function answerCallbackQuery($callback_query_id, $text = null, $show_alert = false) {
    $params = [
        'callback_query_id' => $callback_query_id
    ];
    
    if ($text !== null) {
        $params['text'] = $text;
    }
    
    if ($show_alert) {
        $params['show_alert'] = $show_alert;
    }
    
    return apiRequest('answerCallbackQuery', $params);
}

// ============================================
// KEYBOARD FUNCTIONS
// ============================================

/**
 * Get main menu keyboard
 */
function getMainKeyboard() {
    return [
        [['text' => '💰 Earn', 'callback_data' => 'earn'], ['text' => '💳 Balance', 'callback_data' => 'balance']],
        [['text' => '🏆 Leaderboard', 'callback_data' => 'leaderboard'], ['text' => '👥 Referrals', 'callback_data' => 'referrals']],
        [['text' => '🏧 Withdraw', 'callback_data' => 'withdraw'], ['text' => '⭐ VIP', 'callback_data' => 'vip']],
        [['text' => '🎁 Activation Code', 'callback_data' => 'activation_code'], ['text' => '❓ Help', 'callback_data' => 'help']]
    ];
}

/**
 * Get admin keyboard
 */
function getAdminKeyboard() {
    return [
        [['text' => '📊 Statistics', 'callback_data' => 'admin_stats']],
        [['text' => '➕ Add Balance', 'callback_data' => 'admin_add_balance']],
        [['text' => '➖ Deduct Balance', 'callback_data' => 'admin_deduct_balance']],
        [['text' => '📢 Broadcast Message', 'callback_data' => 'admin_broadcast']],
        [['text' => '📋 Withdrawal Requests', 'callback_data' => 'admin_withdrawals']],
        [['text' => '🔑 Create Activation Code', 'callback_data' => 'admin_create_code']],
        [['text' => '🔙 Main Menu', 'callback_data' => 'main_menu']]
    ];
}

/**
 * Get withdrawal methods keyboard
 */
function getWithdrawKeyboard() {
    return [
        [['text' => '💰 USDT (TRC20)', 'callback_data' => 'withdraw_usdt']],
        [['text' => '📱 PayPal', 'callback_data' => 'withdraw_paypal']],
        [['text' => '🏦 Bank Transfer', 'callback_data' => 'withdraw_bank']],
        [['text' => '📋 My Withdrawals', 'callback_data' => 'my_withdrawals']],
        [['text' => '🔙 Back', 'callback_data' => 'main_menu']]
    ];
}

/**
 * Get VIP plans keyboard
 */
function getVIPKeyboard() {
    global $VIP_BASIC_COST, $VIP_PREMIUM_COST, $VIP_PRO_COST;
    
    return [
        [['text' => "⭐ Basic ({$VIP_BASIC_COST} points)", 'callback_data' => 'vip_basic']],
        [['text' => "⭐⭐ Premium ({$VIP_PREMIUM_COST} points)", 'callback_data' => 'vip_premium']],
        [['text' => "⭐⭐⭐ Pro ({$VIP_PRO_COST} points)", 'callback_data' => 'vip_pro']],
        [['text' => '📋 My VIP Status', 'callback_data' => 'vip_status']],
        [['text' => '🔙 Back', 'callback_data' => 'main_menu']]
    ];
}

/**
 * Get withdrawal confirmation keyboard
 */
function getWithdrawConfirmKeyboard($request_id) {
    return [
        [['text' => '✅ Approve', 'callback_data' => "approve_withdraw_$request_id"]],
        [['text' => '❌ Reject', 'callback_data' => "reject_withdraw_$request_id"]],
        [['text' => '💰 Mark as Paid', 'callback_data' => "paid_withdraw_$request_id"]]
    ];
}

// ============================================
// USER MANAGEMENT FUNCTIONS
// ============================================

/**
 * Create new user
 */
function createNewUser($chat_id, $username = '', $first_name = '') {
    return [
        'balance' => 0,
        'last_earn' => 0,
        'referrals' => 0,
        'ref_code' => substr(md5($chat_id . time() . rand(1000, 9999)), 0, 8),
        'referred_by' => null,
        'username' => $username,
        'first_name' => $first_name,
        'joined' => time(),
        'total_earned' => 0,
        'total_withdrawn' => 0,
        'is_vip' => false,
        'vip_expires' => 0,
        'withdrawal_details' => [],
        'activation_codes_used' => []
    ];
}

/**
 * Check if user is VIP
 */
function isUserVIP($user_data) {
    return isset($user_data['is_vip']) && 
           $user_data['is_vip'] && 
           isset($user_data['vip_expires']) && 
           $user_data['vip_expires'] > time();
}

/**
 * Get VIP multiplier
 */
function getVIPMultiplier($user_data) {
    return isUserVIP($user_data) ? 2 : 1;
}

// ============================================
// VIP MANAGEMENT FUNCTIONS
// ============================================

/**
 * Activate VIP for user
 */
function activateVIP($user_id, $plan, $cost) {
    $users = loadUsers();
    $vip_data = loadVIPData();
    
    if (!isset($users[$user_id])) {
        return false;
    }
    
    // Calculate expiry based on plan
    $duration_days = 30; // Default 30 days for all plans
    $expiry_time = time() + ($duration_days * 24 * 60 * 60);
    
    // Update user data
    $users[$user_id]['is_vip'] = true;
    $users[$user_id]['vip_expires'] = $expiry_time;
    $users[$user_id]['vip_plan'] = $plan;
    
    // Update VIP data
    $vip_data['vip_users'][$user_id] = [
        'plan' => $plan,
        'activated' => time(),
        'expires' => $expiry_time,
        'cost' => $cost
    ];
    
    // Schedule reminder (3 days before expiry)
    $reminder_time = $expiry_time - (3 * 24 * 60 * 60);
    if (!isset($vip_data['reminders_sent'][$user_id])) {
        $vip_data['reminders_sent'][$user_id] = [];
    }
    
    // Save data
    saveUsers($users);
    saveVIPData($vip_data);
    
    return true;
}

/**
 * Check and send VIP expiry reminders
 */
function checkVIPReminders() {
    $vip_data = loadVIPData();
    $users = loadUsers();
    $now = time();
    
    foreach ($vip_data['vip_users'] as $user_id => $vip_info) {
        if ($vip_info['expires'] <= $now) {
            // VIP expired
            if (isset($users[$user_id])) {
                $users[$user_id]['is_vip'] = false;
            }
            continue;
        }
        
        // Check if reminder should be sent (3 days before expiry)
        $reminder_time = $vip_info['expires'] - (3 * 24 * 60 * 60);
        if ($now >= $reminder_time && $now < $reminder_time + 3600) { // Within 1 hour of reminder time
            // Check if reminder already sent
            if (!isset($vip_data['reminders_sent'][$user_id]) || 
                !in_array('3day', $vip_data['reminders_sent'][$user_id])) {
                
                $days_left = ceil(($vip_info['expires'] - $now) / (24 * 60 * 60));
                $message = "⏳ <b>VIP Expiry Reminder</b>\n\nYour VIP membership expires in {$days_left} days.\nRenew now to continue enjoying 2x earning rate!";
                
                sendMessage($user_id, $message);
                
                // Mark reminder as sent
                if (!isset($vip_data['reminders_sent'][$user_id])) {
                    $vip_data['reminders_sent'][$user_id] = [];
                }
                $vip_data['reminders_sent'][$user_id][] = '3day';
                saveVIPData($vip_data);
            }
        }
    }
    
    saveUsers($users);
}

// ============================================
// WITHDRAWAL MANAGEMENT
// ============================================

/**
 * Create withdrawal request
 */
function createWithdrawalRequest($user_id, $amount, $method, $details = '') {
    $users = loadUsers();
    $requests = loadWithdrawRequests();
    
    if (!isset($users[$user_id]) || $users[$user_id]['balance'] < $amount) {
        return false;
    }
    
    $request_id = uniqid('WDR_', true);
    $new_request = [
        'id' => $request_id,
        'user_id' => $user_id,
        'amount' => $amount,
        'method' => $method,
        'details' => $details,
        'status' => 'pending', // pending, approved, rejected, paid
        'created_at' => time(),
        'processed_at' => null,
        'processed_by' => null,
        'notes' => ''
    ];
    
    // Deduct balance immediately
    $users[$user_id]['balance'] -= $amount;
    $users[$user_id]['total_withdrawn'] = ($users[$user_id]['total_withdrawn'] ?? 0) + $amount;
    
    // Add to requests
    $requests[$request_id] = $new_request;
    
    // Save data
    saveUsers($users);
    saveWithdrawRequests($requests);
    
    return $request_id;
}

/**
 * Process withdrawal request (approve/reject/paid)
 */
function processWithdrawalRequest($request_id, $action, $admin_id = null, $notes = '') {
    $requests = loadWithdrawRequests();
    $users = loadUsers();
    
    if (!isset($requests[$request_id])) {
        return false;
    }
    
    $request = $requests[$request_id];
    
    switch ($action) {
        case 'approve':
            $requests[$request_id]['status'] = 'approved';
            break;
            
        case 'reject':
            $requests[$request_id]['status'] = 'rejected';
            // Refund balance to user
            if (isset($users[$request['user_id']])) {
                $users[$request['user_id']]['balance'] += $request['amount'];
                $users[$request['user_id']]['total_withdrawn'] -= $request['amount'];
                
                // Notify user
                $message = "❌ <b>Withdrawal Rejected</b>\n\nRequest ID: {$request_id}\nAmount: {$request['amount']} points\nReason: {$notes}\n\nYour points have been refunded to your balance.";
                sendMessage($request['user_id'], $message);
            }
            break;
            
        case 'paid':
            $requests[$request_id]['status'] = 'paid';
            // Notify user
            $message = "✅ <b>Withdrawal Paid</b>\n\nRequest ID: {$request_id}\nAmount: {$request['amount']} points\nMethod: {$request['method']}\nStatus: Payment Sent\n\nThank you for using our service!";
            sendMessage($request['user_id'], $message);
            break;
    }
    
    $requests[$request_id]['processed_at'] = time();
    $requests[$request_id]['processed_by'] = $admin_id;
    $requests[$request_id]['notes'] = $notes;
    
    saveWithdrawRequests($requests);
    saveUsers($users);
    
    return true;
}

// ============================================
// ACTIVATION CODE FUNCTIONS
// ============================================

/**
 * Create activation code
 */
function createActivationCode($points, $max_uses = 1, $created_by = null) {
    $codes = loadActivationCodes();
    
    // Generate unique code
    do {
        $code = strtoupper(substr(md5(time() . rand(1000, 9999)), 0, 8));
    } while (isset($codes[$code]));
    
    $codes[$code] = [
        'points' => $points,
        'used' => false,
        'max_uses' => $max_uses,
        'used_count' => 0,
        'used_by' => [],
        'created_at' => time(),
        'created_by' => $created_by,
        'expires_at' => time() + (30 * 24 * 60 * 60) // 30 days expiry
    ];
    
    saveActivationCodes($codes);
    return $code;
}

/**
 * Use activation code
 */
function useActivationCode($code, $user_id) {
    $codes = loadActivationCodes();
    $users = loadUsers();
    
    if (!isset($codes[$code])) {
        return ['success' => false, 'message' => 'Invalid activation code'];
    }
    
    $code_data = $codes[$code];
    
    // Check if code is expired
    if (isset($code_data['expires_at']) && $code_data['expires_at'] < time()) {
        return ['success' => false, 'message' => 'Activation code has expired'];
    }
    
    // Check if user already used this code
    if (isset($code_data['used_by']) && in_array($user_id, $code_data['used_by'])) {
        return ['success' => false, 'message' => 'You have already used this code'];
    }
    
    // Check max uses
    $used_count = $code_data['used_count'] ?? 0;
    if ($used_count >= $code_data['max_uses']) {
        return ['success' => false, 'message' => 'Activation code has reached maximum uses'];
    }
    
    // Apply points
    if (!isset($users[$user_id])) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    $users[$user_id]['balance'] += $code_data['points'];
    
    // Update code usage
    $codes[$code]['used_count'] = $used_count + 1;
    $codes[$code]['used_by'][] = $user_id;
    
    if ($codes[$code]['used_count'] >= $codes[$code]['max_uses']) {
        $codes[$code]['used'] = true;
    }
    
    // Track in user data
    if (!isset($users[$user_id]['activation_codes_used'])) {
        $users[$user_id]['activation_codes_used'] = [];
    }
    $users[$user_id]['activation_codes_used'][] = [
        'code' => $code,
        'points' => $code_data['points'],
        'used_at' => time()
    ];
    
    saveActivationCodes($codes);
    saveUsers($users);
    
    return [
        'success' => true, 
        'message' => "Activation code applied! {$code_data['points']} points added to your account.",
        'points' => $code_data['points']
    ];
}

// ============================================
// CALLBACK QUERY PROCESSING
// ============================================

/**
 * Process callback query
 */
function processCallbackQuery($callback_query) {
    global $ADMIN_IDS, $WITHDRAW_MIN, $EARN_AMOUNT, $EARN_COOLDOWN;
    global $REFERRAL_BONUS, $VIP_BASIC_COST, $VIP_PREMIUM_COST, $VIP_PRO_COST;
    
    $chat_id = $callback_query['message']['chat']['id'];
    $message_id = $callback_query['message']['message_id'];
    $callback_id = $callback_query['id'];
    $data = $callback_query['data'];
    
    // Answer callback query immediately
    answerCallbackQuery($callback_id, 'Processing...', false);
    
    // Load data
    $users = loadUsers();
    $vip_data = loadVIPData();
    
    // Initialize user if doesn't exist
    if (!isset($users[$chat_id])) {
        $users[$chat_id] = createNewUser($chat_id);
    }
    
    $user = &$users[$chat_id];
    
    // Check for admin commands first
    if (in_array($chat_id, $ADMIN_IDS)) {
        // Admin withdrawal management
        if (strpos($data, 'approve_withdraw_') === 0) {
            $request_id = substr($data, 17);
            if (processWithdrawalRequest($request_id, 'approve', $chat_id, 'Approved by admin')) {
                sendMessage($chat_id, "✅ Withdrawal request {$request_id} approved.");
                
                // Notify user
                $requests = loadWithdrawRequests();
                if (isset($requests[$request_id])) {
                    $req = $requests[$request_id];
                    sendMessage($req['user_id'], "✅ <b>Withdrawal Approved</b>\n\nRequest ID: {$request_id}\nAmount: {$req['amount']} points\nStatus: Approved - Awaiting payment");
                }
            }
            return;
        }
        
        if (strpos($data, 'reject_withdraw_') === 0) {
            $request_id = substr($data, 16);
            sendMessage($chat_id, "Please send the rejection reason for request {$request_id}:");
            $user['awaiting_input'] = ['type' => 'reject_reason', 'request_id' => $request_id];
            saveUsers($users);
            return;
        }
        
        if (strpos($data, 'paid_withdraw_') === 0) {
            $request_id = substr($data, 14);
            if (processWithdrawalRequest($request_id, 'paid', $chat_id, 'Marked as paid by admin')) {
                sendMessage($chat_id, "✅ Withdrawal request {$request_id} marked as paid.");
            }
            return;
        }
    }
    
    // Process main menu callbacks
    switch ($data) {
        case 'earn':
            $time_diff = time() - $user['last_earn'];
            if ($time_diff < $EARN_COOLDOWN) {
                $remaining = $EARN_COOLDOWN - $time_diff;
                $message = "⏳ <b>Please Wait</b>\n\nYou can earn again in {$remaining} seconds.";
            } else {
                $multiplier = getVIPMultiplier($user);
                $earn_amount = $EARN_AMOUNT * $multiplier;
                
                $user['balance'] += $earn_amount;
                $user['last_earn'] = time();
                $user['total_earned'] = ($user['total_earned'] ?? 0) + $earn_amount;
                
                $bonus_text = $multiplier > 1 ? " (VIP 2x Bonus!)" : "";
                $message = "✅ <b>Points Earned!</b>\n\n+{$earn_amount} points{$bonus_text}\nNew Balance: {$user['balance']} points";
            }
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
            
        case 'balance':
            $vip_status = isUserVIP($user) ? 
                "⭐ VIP (Expires: " . date('Y-m-d H:i:s', $user['vip_expires']) . ")" : 
                "Regular User";
            
            $message = "💳 <b>Your Balance</b>\n\n" .
                      "Points: {$user['balance']}\n" .
                      "Total Earned: " . ($user['total_earned'] ?? 0) . "\n" .
                      "Total Withdrawn: " . ($user['total_withdrawn'] ?? 0) . "\n" .
                      "Referrals: {$user['referrals']}\n" .
                      "Status: {$vip_status}";
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
            
        case 'leaderboard':
            $leaderboard_message = getLeaderboard();
            sendMessage($chat_id, $leaderboard_message, getMainKeyboard());
            break;
            
        case 'referrals':
            $bot_username = explode(':', $GLOBALS['BOT_TOKEN'])[0] ?? 'your_bot';
            $ref_link = "https://t.me/{$bot_username}?start={$user['ref_code']}";
            
            $message = "👥 <b>Referral System</b>\n\n" .
                      "Your Referral Code: <code>{$user['ref_code']}</code>\n" .
                      "Total Referrals: {$user['referrals']}\n" .
                      "Bonus per Referral: {$REFERRAL_BONUS} points\n\n" .
                      "<b>Your Referral Link:</b>\n" .
                      "<code>{$ref_link}</code>\n\n" .
                      "Share this link and earn {$REFERRAL_BONUS} points for each new user who joins!";
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
            
        case 'withdraw':
            if ($user['balance'] < $WITHDRAW_MIN) {
                $needed = $WITHDRAW_MIN - $user['balance'];
                $message = "⚠️ <b>Minimum Not Met</b>\n\n" .
                          "Minimum Withdrawal: {$WITHDRAW_MIN} points\n" .
                          "Your Balance: {$user['balance']} points\n" .
                          "You need {$needed} more points to withdraw.";
                sendMessage($chat_id, $message, getMainKeyboard());
            } else {
                $message = "🏧 <b>Withdraw Points</b>\n\n" .
                          "Your Balance: {$user['balance']} points\n" .
                          "Minimum: {$WITHDRAW_MIN} points\n\n" .
                          "Select payment method:";
                sendMessage($chat_id, $message, getWithdrawKeyboard());
            }
            break;
            
        case 'withdraw_usdt':
        case 'withdraw_paypal':
        case 'withdraw_bank':
            $method = str_replace('withdraw_', '', $data);
            $user['awaiting_input'] = ['type' => 'withdraw_amount', 'method' => $method];
            saveUsers($users);
            
            $message = "📝 <b>Enter Withdrawal Amount</b>\n\n" .
                      "Method: " . strtoupper($method) . "\n" .
                      "Your Balance: {$user['balance']} points\n" .
                      "Minimum: {$WITHDRAW_MIN} points\n\n" .
                      "Please send the amount you want to withdraw:";
            sendMessage($chat_id, $message);
            break;
            
        case 'my_withdrawals':
            $requests = loadWithdrawRequests();
            $user_requests = array_filter($requests, function($req) use ($chat_id) {
                return $req['user_id'] == $chat_id;
            });
            
            if (empty($user_requests)) {
                $message = "📋 <b>My Withdrawals</b>\n\nNo withdrawal requests found.";
            } else {
                $message = "📋 <b>My Withdrawals</b>\n\n";
                foreach ($user_requests as $req) {
                    $status_emoji = $req['status'] == 'paid' ? '✅' : 
                                   ($req['status'] == 'approved' ? '⏳' : 
                                   ($req['status'] == 'rejected' ? '❌' : '🕒'));
                    
                    $message .= "ID: {$req['id']}\n" .
                               "Amount: {$req['amount']} points\n" .
                               "Method: {$req['method']}\n" .
                               "Status: {$status_emoji} " . ucfirst($req['status']) . "\n" .
                               "Date: " . date('Y-m-d H:i:s', $req['created_at']) . "\n" .
                               "----------------\n";
                }
            }
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
            
        case 'vip':
            $message = "⭐ <b>VIP Membership</b>\n\n" .
                      "<b>Benefits:</b>\n" .
                      "• 2x Earning Rate\n" .
                      "• Priority Support\n" .
                      "• Special Bonuses\n" .
                      "• No Ads\n\n" .
                      "<b>Plans:</b>\n" .
                      "• Basic: {$VIP_BASIC_COST} points (30 days)\n" .
                      "• Premium: {$VIP_PREMIUM_COST} points (30 days)\n" .
                      "• Pro: {$VIP_PRO_COST} points (30 days)\n\n" .
                      "Select a plan:";
            sendMessage($chat_id, $message, getVIPKeyboard());
            break;
            
        case 'vip_basic':
            if ($user['balance'] >= $VIP_BASIC_COST) {
                $user['balance'] -= $VIP_BASIC_COST;
                activateVIP($chat_id, 'basic', $VIP_BASIC_COST);
                $user = $users[$chat_id]; // Reload user data after VIP activation
                
                $message = "✅ <b>VIP Basic Activated!</b>\n\n" .
                          "You now have 2x earning rate for 30 days!\n" .
                          "Remaining Balance: {$user['balance']} points";
            } else {
                $needed = $VIP_BASIC_COST - $user['balance'];
                $message = "❌ <b>Insufficient Balance</b>\n\n" .
                          "VIP Basic Cost: {$VIP_BASIC_COST} points\n" .
                          "Your Balance: {$user['balance']} points\n" .
                          "You need {$needed} more points!";
            }
            sendMessage($chat_id, $message, getVIPKeyboard());
            break;
            
        case 'vip_premium':
            if ($user['balance'] >= $VIP_PREMIUM_COST) {
                $user['balance'] -= $VIP_PREMIUM_COST;
                activateVIP($chat_id, 'premium', $VIP_PREMIUM_COST);
                $user = $users[$chat_id];
                
                $message = "✅ <b>VIP Premium Activated!</b>\n\n" .
                          "You now have 2x earning rate for 30 days!\n" .
                          "Remaining Balance: {$user['balance']} points";
            } else {
                $needed = $VIP_PREMIUM_COST - $user['balance'];
                $message = "❌ <b>Insufficient Balance</b>\n\n" .
                          "VIP Premium Cost: {$VIP_PREMIUM_COST} points\n" .
                          "Your Balance: {$user['balance']} points\n" .
                          "You need {$needed} more points!";
            }
            sendMessage($chat_id, $message, getVIPKeyboard());
            break;
            
        case 'vip_pro':
            if ($user['balance'] >= $VIP_PRO_COST) {
                $user['balance'] -= $VIP_PRO_COST;
                activateVIP($chat_id, 'pro', $VIP_PRO_COST);
                $user = $users[$chat_id];
                
                $message = "✅ <b>VIP Pro Activated!</b>\n\n" .
                          "You now have 2x earning rate for 30 days!\n" .
                          "Remaining Balance: {$user['balance']} points";
            } else {
                $needed = $VIP_PRO_COST - $user['balance'];
                $message = "❌ <b>Insufficient Balance</b>\n\n" .
                          "VIP Pro Cost: {$VIP_PRO_COST} points\n" .
                          "Your Balance: {$user['balance']} points\n" .
                          "You need {$needed} more points!";
            }
            sendMessage($chat_id, $message, getVIPKeyboard());
            break;
            
        case 'vip_status':
            if (isUserVIP($user)) {
                $expires = $user['vip_expires'];
                $days_left = ceil(($expires - time()) / (24 * 60 * 60));
                $plan = $user['vip_plan'] ?? 'Unknown';
                
                $message = "⭐ <b>Your VIP Status</b>\n\n" .
                          "Plan: " . ucfirst($plan) . "\n" .
                          "Expires: " . date('Y-m-d H:i:s', $expires) . "\n" .
                          "Days Left: {$days_left}\n" .
                          "Multiplier: 2x Earning Rate";
            } else {
                $message = "❌ <b>No Active VIP</b>\n\n" .
                          "You don't have an active VIP membership.\n" .
                          "Purchase a VIP plan to get 2x earning rate!";
            }
            sendMessage($chat_id, $message, getVIPKeyboard());
            break;
            
        case 'activation_code':
            $message = "🎁 <b>Activation Code</b>\n\n" .
                      "Enter an activation code to receive bonus points!\n\n" .
                      "Please send the activation code:";
            sendMessage($chat_id, $message);
            $user['awaiting_input'] = ['type' => 'activation_code'];
            saveUsers($users);
            break;
            
        case 'help':
            $message = "❓ <b>Help Center</b>\n\n" .
                      "<b>Commands:</b>\n" .
                      "/start - Start the bot\n" .
                      "/help - Show this help message\n\n" .
                      "<b>How to Earn:</b>\n" .
                      "• Click 'Earn' button every {$EARN_COOLDOWN} seconds\n" .
                      "• Earn {$EARN_AMOUNT} points each time\n" .
                      "• VIP users earn 2x points\n\n" .
                      "<b>Referral System:</b>\n" .
                      "• Share your referral link\n" .
                      "• Earn {$REFERRAL_BONUS} points per referral\n\n" .
                      "<b>Withdrawal:</b>\n" .
                      "• Minimum: {$WITHDRAW_MIN} points\n" .
                      "• Multiple payment methods\n\n" .
                      "<b>VIP Membership:</b>\n" .
                      "• 2x earning rate\n" .
                      "• Priority support\n" .
                      "• Special bonuses\n\n" .
                      "Use the buttons below to navigate!";
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
            
        case 'admin':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $message = "👑 <b>Admin Panel</b>\n\n" .
                          "Welcome to the admin panel!\n" .
                          "Select an option below:";
                sendMessage($chat_id, $message, getAdminKeyboard());
            } else {
                $message = "⛔ <b>Access Denied</b>\n\n" .
                          "You are not authorized to access the admin panel.";
                sendMessage($chat_id, $message, getMainKeyboard());
            }
            break;
            
        case 'admin_stats':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $stats_message = getAdminStatistics();
                sendMessage($chat_id, $stats_message, getAdminKeyboard());
            }
            break;
            
        case 'admin_add_balance':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $message = "➕ <b>Add Balance</b>\n\n" .
                          "Send user ID and amount in this format:\n" .
                          "<code>user_id amount</code>\n\n" .
                          "Example: <code>123456789 1000</code>";
                sendMessage($chat_id, $message);
                $user['awaiting_input'] = ['type' => 'admin_add_balance'];
                saveUsers($users);
            }
            break;
            
        case 'admin_deduct_balance':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $message = "➖ <b>Deduct Balance</b>\n\n" .
                          "Send user ID and amount in this format:\n" .
                          "<code>user_id amount</code>\n\n" .
                          "Example: <code>123456789 500</code>";
                sendMessage($chat_id, $message);
                $user['awaiting_input'] = ['type' => 'admin_deduct_balance'];
                saveUsers($users);
            }
            break;
            
        case 'admin_broadcast':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $message = "📢 <b>Broadcast Message</b>\n\n" .
                          "Send the message you want to broadcast to all users:";
                sendMessage($chat_id, $message);
                $user['awaiting_input'] = ['type' => 'admin_broadcast'];
                saveUsers($users);
            }
            break;
            
        case 'admin_withdrawals':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $requests = loadWithdrawRequests();
                $pending_requests = array_filter($requests, function($req) {
                    return $req['status'] === 'pending';
                });
                
                if (empty($pending_requests)) {
                    $message = "📋 <b>Withdrawal Requests</b>\n\nNo pending withdrawal requests.";
                } else {
                    $message = "📋 <b>Pending Withdrawal Requests</b>\n\n";
                    foreach ($pending_requests as $req) {
                        $message .= "ID: {$req['id']}\n" .
                                   "User: {$req['user_id']}\n" .
                                   "Amount: {$req['amount']} points\n" .
                                   "Method: {$req['method']}\n" .
                                   "Date: " . date('Y-m-d H:i:s', $req['created_at']) . "\n" .
                                   "----------------\n";
                    }
                }
                sendMessage($chat_id, $message, getAdminKeyboard());
            }
            break;
            
        case 'admin_create_code':
            if (in_array($chat_id, $ADMIN_IDS)) {
                $message = "🔑 <b>Create Activation Code</b>\n\n" .
                          "Send points amount and max uses in this format:\n" .
                          "<code>points max_uses</code>\n\n" .
                          "Example: <code>100 10</code>\n" .
                          "This creates a code worth 100 points that can be used 10 times.";
                sendMessage($chat_id, $message);
                $user['awaiting_input'] = ['type' => 'admin_create_code'];
                saveUsers($users);
            }
            break;
            
        case 'main_menu':
            $message = "🏠 <b>Main Menu</b>\n\n" .
                      "Welcome back! Select an option:";
            sendMessage($chat_id, $message, getMainKeyboard());
            break;
    }
    
    // Save updated user data
    saveUsers($users);
}

// ============================================
// MESSAGE PROCESSING
// ============================================

/**
 * Process incoming message
 */
function processMessage($message) {
    global $ADMIN_IDS, $REFERRAL_BONUS, $WITHDRAW_MIN;
    
    $chat_id = $message['chat']['id'];
    $text = trim($message['text'] ?? '');
    $username = $message['chat']['username'] ?? '';
    $first_name = $message['chat']['first_name'] ?? '';
    
    // Load data
    $users = loadUsers();
    
    // Initialize user if doesn't exist
    if (!isset($users[$chat_id])) {
        $users[$chat_id] = createNewUser($chat_id, $username, $first_name);
    }
    
    $user = &$users[$chat_id];
    
    // Check for awaiting input first
    if (isset($user['awaiting_input'])) {
        $awaiting = $user['awaiting_input'];
        unset($user['awaiting_input']);
        
        switch ($awaiting['type']) {
            case 'withdraw_amount':
                $amount = (int)$text;
                if ($amount < $WITHDRAW_MIN) {
                    $message_text = "❌ <b>Amount Too Low</b>\n\n" .
                                  "Minimum withdrawal: {$WITHDRAW_MIN} points\n" .
                                  "Your amount: {$amount} points";
                    sendMessage($chat_id, $message_text);
                    return;
                }
                
                if ($amount > $user['balance']) {
                    $message_text = "❌ <b>Insufficient Balance</b>\n\n" .
                                  "Your balance: {$user['balance']} points\n" .
                                  "Requested amount: {$amount} points";
                    sendMessage($chat_id, $message_text);
                    return;
                }
                
                // Ask for payment details
                $method = $awaiting['method'];
                $user['awaiting_input'] = [
                    'type' => 'withdraw_details',
                    'method' => $method,
                    'amount' => $amount
                ];
                
                $message_text = "📝 <b>Enter Payment Details</b>\n\n" .
                              "Amount: {$amount} points\n" .
                              "Method: " . strtoupper($method) . "\n\n" .
                              "Please send your payment details:\n" .
                              ($method === 'usdt' ? "• USDT TRC20 address\n" : "") .
                              ($method === 'paypal' ? "• PayPal email address\n" : "") .
                              ($method === 'bank' ? "• Bank account details (Account name, number, bank name)\n" : "");
                sendMessage($chat_id, $message_text);
                break;
                
            case 'withdraw_details':
                $method = $awaiting['method'];
                $amount = $awaiting['amount'];
                $details = $text;
                
                // Create withdrawal request
                $request_id = createWithdrawalRequest($chat_id, $amount, $method, $details);
                
                if ($request_id) {
                    // Notify user
                    $message_text = "✅ <b>Withdrawal Request Created</b>\n\n" .
                                  "Request ID: {$request_id}\n" .
                                  "Amount: {$amount} points\n" .
                                  "Method: " . strtoupper($method) . "\n" .
                                  "Status: ⏳ Pending\n\n" .
                                  "Our team will process your request within 24 hours.";
                    sendMessage($chat_id, $message_text, getMainKeyboard());
                    
                    // Notify admins
                    $admin_message = "📋 <b>New Withdrawal Request</b>\n\n" .
                                   "Request ID: {$request_id}\n" .
                                   "User: {$chat_id}\n" .
                                   "Amount: {$amount} points\n" .
                                   "Method: " . strtoupper($method) . "\n" .
                                   "Details: {$details}\n" .
                                   "Time: " . date('Y-m-d H:i:s');
                    
                    foreach ($ADMIN_IDS as $admin_id) {
                        if ($admin_id) {
                            $requests = loadWithdrawRequests();
                            if (isset($requests[$request_id])) {
                                sendMessage($admin_id, $admin_message, getWithdrawConfirmKeyboard($request_id));
                            }
                        }
                    }
                } else {
                    sendMessage($chat_id, "❌ Failed to create withdrawal request. Please try again.", getMainKeyboard());
                }
                break;
                
            case 'activation_code':
                $result = useActivationCode(strtoupper($text), $chat_id);
                if ($result['success']) {
                    $message_text = "✅ <b>Activation Code Applied!</b>\n\n" .
                                  "{$result['message']}\n" .
                                  "New Balance: {$user['balance']} points";
                } else {
                    $message_text = "❌ <b>Activation Failed</b>\n\n" .
                                  "{$result['message']}";
                }
                sendMessage($chat_id, $message_text, getMainKeyboard());
                break;
                
            case 'admin_add_balance':
                if (in_array($chat_id, $ADMIN_IDS)) {
                    $parts = explode(' ', $text, 2);
                    if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                        $target_id = $parts[0];
                        $amount = (int)$parts[1];
                        
                        if (isset($users[$target_id])) {
                            $users[$target_id]['balance'] += $amount;
                            $users[$target_id]['total_earned'] = ($users[$target_id]['total_earned'] ?? 0) + $amount;
                            
                            $message_text = "✅ <b>Balance Added</b>\n\n" .
                                          "User: {$target_id}\n" .
                                          "Amount: +{$amount} points\n" .
                                          "New Balance: {$users[$target_id]['balance']} points";
                            sendMessage($chat_id, $message_text, getAdminKeyboard());
                            
                            // Notify user
                            sendMessage($target_id, "🎁 <b>Bonus Received!</b>\n\nAdmin added {$amount} points to your account!\nNew Balance: {$users[$target_id]['balance']} points");
                        } else {
                            sendMessage($chat_id, "❌ User not found: {$target_id}", getAdminKeyboard());
                        }
                    } else {
                        sendMessage($chat_id, "❌ Invalid format. Use: <code>user_id amount</code>", getAdminKeyboard());
                    }
                }
                break;
                
            case 'admin_deduct_balance':
                if (in_array($chat_id, $ADMIN_IDS)) {
                    $parts = explode(' ', $text, 2);
                    if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                        $target_id = $parts[0];
                        $amount = (int)$parts[1];
                        
                        if (isset($users[$target_id])) {
                            if ($users[$target_id]['balance'] >= $amount) {
                                $users[$target_id]['balance'] -= $amount;
                                
                                $message_text = "✅ <b>Balance Deducted</b>\n\n" .
                                              "User: {$target_id}\n" .
                                              "Amount: -{$amount} points\n" .
                                              "New Balance: {$users[$target_id]['balance']} points";
                                sendMessage($chat_id, $message_text, getAdminKeyboard());
                                
                                // Notify user
                                sendMessage($target_id, "⚠️ <b>Balance Deducted</b>\n\nAdmin deducted {$amount} points from your account.\nNew Balance: {$users[$target_id]['balance']} points");
                            } else {
                                sendMessage($chat_id, "❌ User has insufficient balance", getAdminKeyboard());
                            }
                        } else {
                            sendMessage($chat_id, "❌ User not found: {$target_id}", getAdminKeyboard());
                        }
                    } else {
                        sendMessage($chat_id, "❌ Invalid format. Use: <code>user_id amount</code>", getAdminKeyboard());
                    }
                }
                break;
                
            case 'admin_broadcast':
                if (in_array($chat_id, $ADMIN_IDS)) {
                    $sent = 0;
                    $failed = 0;
                    
                    foreach ($users as $user_id => $user_data) {
                        if ($user_id != $chat_id) {
                            $result = sendMessage($user_id, "📢 <b>Announcement from Admin</b>\n\n{$text}");
                            if ($result['ok']) {
                                $sent++;
                            } else {
                                $failed++;
                            }
                            usleep(50000); // 50ms delay to avoid rate limits
                        }
                    }
                    
                    $message_text = "✅ <b>Broadcast Complete</b>\n\n" .
                                  "Sent to: {$sent} users\n" .
                                  "Failed: {$failed} users\n" .
                                  "Total: " . (count($users) - 1) . " users";
                    sendMessage($chat_id, $message_text, getAdminKeyboard());
                }
                break;
                
            case 'admin_create_code':
                if (in_array($chat_id, $ADMIN_IDS)) {
                    $parts = explode(' ', $text, 2);
                    if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                        $points = (int)$parts[0];
                        $max_uses = (int)$parts[1];
                        
                        $code = createActivationCode($points, $max_uses, $chat_id);
                        
                        $message_text = "✅ <b>Activation Code Created</b>\n\n" .
                                      "Code: <code>{$code}</code>\n" .
                                      "Points: {$points}\n" .
                                      "Max Uses: {$max_uses}\n" .
                                      "Expires in 30 days";
                        sendMessage($chat_id, $message_text, getAdminKeyboard());
                    } else {
                        sendMessage($chat_id, "❌ Invalid format. Use: <code>points max_uses</code>", getAdminKeyboard());
                    }
                }
                break;
                
            case 'reject_reason':
                if (in_array($chat_id, $ADMIN_IDS) && isset($awaiting['request_id'])) {
                    $request_id = $awaiting['request_id'];
                    if (processWithdrawalRequest($request_id, 'reject', $chat_id, $text)) {
                        sendMessage($chat_id, "✅ Withdrawal request {$request_id} rejected with reason: {$text}", getAdminKeyboard());
                    }
                }
                break;
        }
        
        saveUsers($users);
        return;
    }
    
    // Process commands
    if (strpos($text, '/start') === 0) {
        $parts = explode(' ', $text);
        $ref_code = $parts[1] ?? null;
        
        // Handle referral
        if ($ref_code && !$user['referred_by']) {
            foreach ($users as $ref_user_id => $ref_user) {
                if ($ref_user['ref_code'] === $ref_code && $ref_user_id != $chat_id) {
                    $user['referred_by'] = $ref_user_id;
                    $users[$ref_user_id]['referrals']++;
                    $users[$ref_user_id]['balance'] += $REFERRAL_BONUS;
                    
                    // Notify referrer
                    $ref_message = "🎉 <b>New Referral!</b>\n\n" .
                                 "User {$first_name} joined using your referral code!\n" .
                                 "+{$REFERRAL_BONUS} points bonus added to your account!";
                    sendMessage($ref_user_id, $ref_message);
                    break;
                }
            }
        }
        
        $welcome_message = "👋 <b>Welcome to Earning Bot, {$first_name}!</b>\n\n" .
                         "Earn points by clicking the 'Earn' button every " . $GLOBALS['EARN_COOLDOWN'] . " seconds.\n" .
                         "Invite friends and earn " . $REFERRAL_BONUS . " points per referral!\n" .
                         "Withdraw your earnings when you reach " . $WITHDRAW_MIN . " points.\n\n" .
                         "Your referral code: <code>{$user['ref_code']}</code>\n\n" .
                         "Select an option below to get started:";
        
        sendMessage($chat_id, $welcome_message, getMainKeyboard());
        
    } elseif (strpos($text, '/help') === 0) {
        $help_message = "❓ <b>Help Center</b>\n\n" .
                       "Use the buttons below to navigate:\n\n" .
                       "• <b>💰 Earn</b> - Get points every " . $GLOBALS['EARN_COOLDOWN'] . " seconds\n" .
                       "• <b>💳 Balance</b> - Check your points & referrals\n" .
                       "• <b>🏆 Leaderboard</b> - See top earners\n" .
                       "• <b>👥 Referrals</b> - Get your referral link\n" .
                       "• <b>🏧 Withdraw</b> - Cash out your points\n" .
                       "• <b>⭐ VIP</b> - Get premium features\n" .
                       "• <b>🎁 Activation Code</b> - Redeem bonus codes\n" .
                       "• <b>❓ Help</b> - Show this message";
        
        sendMessage($chat_id, $help_message, getMainKeyboard());
        
    } elseif (strpos($text, '/admin') === 0 && in_array($chat_id, $ADMIN_IDS)) {
        $admin_message = "👑 <b>Admin Panel</b>\n\n" .
                        "Welcome to the admin panel!\n" .
                        "Select an option below:";
        sendMessage($chat_id, $admin_message, getAdminKeyboard());
        
    } else {
        // If no command matched, show main menu
        $menu_message = "🏠 <b>Main Menu</b>\n\n" .
                       "Hello {$first_name}! Select an option:";
        sendMessage($chat_id, $menu_message, getMainKeyboard());
    }
    
    // Save updated user data
    saveUsers($users);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get leaderboard
 */
function getLeaderboard() {
    $users = loadUsers();
    
    if (empty($users)) {
        return "🏆 <b>Leaderboard</b>\n\nNo users yet. Be the first!";
    }
    
    // Sort by balance
    $sorted_users = $users;
    usort($sorted_users, function($a, $b) {
        return ($b['balance'] ?? 0) - ($a['balance'] ?? 0);
    });
    
    $message = "🏆 <b>Top Earners</b>\n\n";
    $rank = 1;
    
    foreach (array_slice($sorted_users, 0, 10) as $user_data) {
        $username = !empty($user_data['username']) ? "@{$user_data['username']}" : 
                   (!empty($user_data['first_name']) ? $user_data['first_name'] : "User");
        
        $balance = $user_data['balance'] ?? 0;
        $referrals = $user_data['referrals'] ?? 0;
        
        $message .= "{$rank}. {$username}\n";
        $message .= "   Points: {$balance} | Referrals: {$referrals}\n\n";
        $rank++;
    }
    
    return $message;
}

/**
 * Get admin statistics
 */
function getAdminStatistics() {
    $users = loadUsers();
    $vip_data = loadVIPData();
    $requests = loadWithdrawRequests();
    
    $total_users = count($users);
    $total_balance = array_sum(array_column($users, 'balance'));
    $total_referrals = array_sum(array_column($users, 'referrals'));
    $total_earned = array_sum(array_column($users, 'total_earned'));
    $total_withdrawn = array_sum(array_column($users, 'total_withdrawn'));
    
    $vip_users = count(array_filter($users, function($user) {
        return isset($user['is_vip']) && $user['is_vip'] && 
               isset($user['vip_expires']) && $user['vip_expires'] > time();
    }));
    
    $pending_withdrawals = array_filter($requests, function($req) {
        return $req['status'] === 'pending';
    });
    
    $approved_withdrawals = array_filter($requests, function($req) {
        return $req['status'] === 'approved';
    });
    
    $paid_withdrawals = array_filter($requests, function($req) {
        return $req['status'] === 'paid';
    });
    
    $total_pending = array_sum(array_column($pending_withdrawals, 'amount'));
    $total_approved = array_sum(array_column($approved_withdrawals, 'amount'));
    $total_paid = array_sum(array_column($paid_withdrawals, 'amount'));
    
    $message = "📊 <b>Admin Statistics</b>\n\n" .
              "<b>Users:</b>\n" .
              "• Total Users: {$total_users}\n" .
              "• VIP Users: {$vip_users}\n" .
              "• Total Referrals: {$total_referrals}\n\n" .
              "<b>Points:</b>\n" .
              "• Total Balance: {$total_balance}\n" .
              "• Total Earned: {$total_earned}\n" .
              "• Total Withdrawn: {$total_withdrawn}\n\n" .
              "<b>Withdrawals:</b>\n" .
              "• Pending: " . count($pending_withdrawals) . " ({$total_pending} points)\n" .
              "• Approved: " . count($approved_withdrawals) . " ({$total_approved} points)\n" .
              "• Paid: " . count($paid_withdrawals) . " ({$total_paid} points)\n\n" .
              "<b>Bot Status:</b> ✅ Online";
    
    return $message;
}

// ============================================
// MAIN WEBHOOK HANDLER
// ============================================

/**
 * Handle webhook request
 */
function handleWebhook() {
    // Get the input data
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        // Health check endpoint
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'online',
                'timestamp' => time(),
                'service' => 'Telegram Earning Bot',
                'version' => '1.0'
            ]);
            exit;
        }
        
        logError("Empty webhook input");
        http_response_code(400);
        echo "Bad Request";
        exit;
    }
    
    // Decode the update
    $update = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        logError("Invalid JSON in webhook: " . json_last_error_msg());
        http_response_code(400);
        echo "Invalid JSON";
        exit;
    }
    
    // Log the update (for debugging)
    // logError("Webhook received: " . substr($input, 0, 500));
    
    // Process the update
    try {
        // Check for VIP reminders
        checkVIPReminders();
        
        if (isset($update['callback_query'])) {
            processCallbackQuery($update['callback_query']);
        } elseif (isset($update['message'])) {
            processMessage($update['message']);
        }
        
        // Send OK response
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        
    } catch (Exception $e) {
        logError("Error processing webhook: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * Set webhook (for manual setup)
 */
function setWebhook() {
    global $BOT_TOKEN;
    
    if (!isset($_GET['url'])) {
        echo "Please provide URL parameter: ?url=https://your-domain.com/";
        exit;
    }
    
    $webhook_url = $_GET['url'];
    $result = apiRequest('setWebhook', ['url' => $webhook_url]);
    
    header('Content-Type: application/json');
    echo json_encode($result, JSON_PRETTY_PRINT);
}

/**
 * Get bot info
 */
function getBotInfo() {
    $result = apiRequest('getMe');
    
    header('Content-Type: application/json');
    echo json_encode($result, JSON_PRETTY_PRINT);
}

// ============================================
// ROUTING
// ============================================

// Set proper headers
header('Content-Type: application/json; charset=utf-8');

// Handle different endpoints
$request_uri = $_SERVER['REQUEST_URI'] ?? '';
$query_string = $_SERVER['QUERY_STRING'] ?? '';

// Remove query string from URI
if (strpos($request_uri, '?') !== false) {
    $request_uri = strstr($request_uri, '?', true);
}

// Route the request
switch ($request_uri) {
    case '/setwebhook':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            setWebhook();
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/botinfo':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            getBotInfo();
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/health':
    case '/':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'online',
                'timestamp' => time(),
                'service' => 'Telegram Earning Bot',
                'version' => '1.0',
                'endpoints' => [
                    'POST /' => 'Webhook endpoint',
                    'GET /health' => 'Health check',
                    'GET /setwebhook?url=...' => 'Set webhook URL',
                    'GET /botinfo' => 'Get bot information'
                ]
            ]);
        } else {
            handleWebhook();
        }
        break;
        
    default:
        // Default to webhook handler for POST, health check for GET
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            handleWebhook();
        } else {
            header('Location: /health');
        }
        break;
}
?>