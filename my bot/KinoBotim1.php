<?php
/**
 * Kino-bot – tozalangan va tuzatilgan versiya (single-file)
 * Muallif: Ahliddin uchun tozalangan variant
 * Sana: 2025-08-22
 */

ini_set('display_errors', true);
error_reporting(E_ALL);

/* ===================  SOZLAMALAR  =================== */

// !!! Prod muhitda .env ishlating !!!
define('API_KEY', '7344937940:AAG9Ogg4Iu_aIxIsY9dplOtyyfXjPig6-W0');

$idbot  = 7344937940;
$umidjon = 6618546857; // super-admin
$owners = [$umidjon];
$user   = "muhammadaziz568"; // admin username for reklama templating

define('DB_HOST', 'localhost');
define('DB_USER', '68862b8d5e401_kinoo');
define('DB_PASS', 'kinooo');
define('DB_NAME', '68862b8d5e401_kinoo');

date_default_timezone_set('Asia/Tashkent');
$soat = date('H:i');
$sana = date('d.m.Y');

/* ===================  YORDAMCHI FUNKSIYALAR  =================== */

function bot($method, $datas = []) {
    $url = "https://api.telegram.org/bot" . API_KEY . "/" . $method;
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $datas
    ]);
    $res = curl_exec($ch);
    if (curl_error($ch)) {
        error_log("CURL error: " . curl_error($ch));
        return null;
    }
    return json_decode($res);
}

function sendMessage($id, $text, $key = null){
    return bot('sendMessage', [
        'chat_id' => $id,
        'text' => $text,
        'parse_mode' => 'html',
        'disable_web_page_preview' => true,
        'reply_markup' => $key
    ]);
}

function editMessageText($cid, $mid, $text, $key = null){
    return bot('editMessageText', [
        'chat_id' => $cid,
        'message_id' => $mid,
        'text' => $text,
        'parse_mode' => 'html',
        'disable_web_page_preview' => true,
        'reply_markup' => $key
    ]);
}

function sendVideo($cid, $f_id, $text, $key = null){
    return bot('sendVideo', [
        'chat_id' => $cid,
        'video' => $f_id,
        'caption' => $text,
        'parse_mode' => 'html',
        'reply_markup' => $key
    ]);
}

function sendPhoto($cid, $f_id, $text, $key = null){
    return bot('sendPhoto', [
        'chat_id' => $cid,
        'photo' => $f_id,
        'caption' => $text,
        'parse_mode' => 'html',
        'reply_markup' => $key
    ]);
}

function copyMessage($id, $from_chat_id, $message_id){
    return bot('copyMessage', [
        'chat_id' => $id,
        'from_chat_id' => $from_chat_id,
        'message_id' => $message_id
    ]);
}

function forwardMessage($from_id, $cid, $mid){
    return bot('forwardMessage', [
        'from_chat_id' => $from_id,
        'chat_id' => $cid,
        'message_id' => $mid
    ]);
}

function deleteMessage($cid, $mid){
    return bot('deleteMessage', [
        'chat_id' => $cid,
        'message_id' => $mid
    ]);
}

function getChatMember($cid, $userid){
    return bot('getChatMember', [
        'chat_id' => $cid,
        'user_id' => $userid
    ]);
}

function replyKeyboard($key){
    return json_encode(['keyboard' => $key, 'resize_keyboard' => true]);
}

function removeKeyboard(){
    return json_encode(['remove_keyboard' => true]);
}

function getName($id){
    $chat = bot('getChat', ['chat_id' => $id]);
    if ($chat && isset($chat->result->first_name) && $chat->result->first_name) {
        return $chat->result->first_name;
    }
    return ($chat && isset($chat->result->title)) ? $chat->result->title : "Foydalanuvchi";
}

function getAdmin($chat){
    $url = "https://api.telegram.org/bot".API_KEY."/getChatAdministrators?chat_id=".$chat;
    $result = @file_get_contents($url);
    if ($result === false) return false;
    $result = json_decode($result);
    return isset($result->ok) && $result->ok;
}

function fs_read($path, $default = ''){
    return file_exists($path) ? file_get_contents($path) : $default;
}

function fs_write($path, $content){
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    return file_put_contents($path, $content);
}

function deleteFolder($path){
    if (is_dir($path)) {
        $files = array_diff(scandir($path), ['.', '..']);
        foreach ($files as $file) {
            $target = $path . DIRECTORY_SEPARATOR . $file;
            if (is_dir($target)) deleteFolder($target);
            else @unlink($target);
        }
        return @rmdir($path);
    } elseif (is_file($path)) {
        return @unlink($path);
    }
    return false;
}

/**
 * Majburiy obuna tekshirish + Instagram tugmasi
 * Qaytadi: true (hammasi joyida) yoki false (obuna talab qilinadi va xabar yuboriladi)
 */
function joinchat($id){
    $array = ["inline_keyboard" => []];

    // Instagram – doimiy tugma (obuna holatini tekshirmaymiz, lekin tugma bor)
    $instagram = "https://www.instagram.com/kinolar.uztv?igsh=MTIzdnZxc3RjdzdkNA==";
    $array['inline_keyboard'][] = [
        ['text' => "❌ Instagram: Obuna bo‘ling", 'url' => $instagram]
    ];

    $kanallar = fs_read("admin/kanal.txt");
    if (trim($kanallar) === '') {
        return true; // majburiy obuna o‘chirilgan bo‘lsa, o‘tkazamiz
    }

    $ex = array_values(array_filter(array_map('trim', explode("\n", $kanallar))));
    $uns = false;

    foreach ($ex as $chanId) {
        $url = fs_read("admin/links/$chanId");
        $getChat = bot('getChat', ['chat_id' => $chanId]);
        $ism = ($getChat && isset($getChat->result->title)) ? $getChat->result->title : "Kanal";

        $ret = getChatMember($chanId, $id);
        $stat = ($ret && isset($ret->result->status)) ? $ret->result->status : null;

        if ($stat === "left" || $stat === null) {
            // join request ro‘yxatidan tekshiramiz
            $get = fs_read("admin/zayavka/$chanId", "");
            if (mb_stripos($get, (string)$id) !== false) {
                $stat = "member";
            } else {
                $stat = "left";
            }
        }

        if (in_array($stat, ["creator", "administrator", "member"])) {
            $array['inline_keyboard'][] = [
                ['text' => "✅ " . $ism, 'url' => $url ?: "https://t.me/".ltrim($chanId, '@')]
            ];
        } else {
            $array['inline_keyboard'][] = [
                ['text' => "❌ " . $ism, 'url' => $url ?: "https://t.me/".ltrim($chanId, '@')]
            ];
            $uns = true;
        }
    }

    $array['inline_keyboard'][] = [
        ['text' => "Obuna Bo’ldim ✅", 'callback_data' => "check"]
    ];

    if ($uns === true) {
        sendMessage($id, "❌ <b>Botdan to'liq foydalanish uchun quyidagi kanallarimizga va Instagram profilga obuna bo'ling!</b>", json_encode($array));
        return false;
    }
    return true;
}

/* ===================  MYSQL ULANISH  =================== */

$connect = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
mysqli_set_charset($connect, 'utf8mb4');

if (!$connect) {
    die("<h2 style='color:red;'>❌ SQL baza ulanmagan! Xatolik: " . mysqli_connect_error() . "</h2>");
} else {
    echo "<h2 style='color:green;'>✅ SQL baza ulandi!</h2>";
}

/* ===================  JADVAL/TABLITSA LAYOUT  =================== */

mysqli_query($connect, "CREATE TABLE IF NOT EXISTS data(
    id INT(20) PRIMARY KEY,
    file_name VARCHAR(256),
    file_id VARCHAR(256),
    film_name VARCHAR(256),
    film_date VARCHAR(256)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($connect, "CREATE TABLE IF NOT EXISTS settings(
    id INT(20) PRIMARY KEY,
    kino INT(11),
    kino2 INT(11)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($connect, "CREATE TABLE IF NOT EXISTS user_id(
    uid INT(20) AUTO_INCREMENT PRIMARY KEY,
    id VARCHAR(256),
    step VARCHAR(256),
    ban TINYINT(1),
    lastmsg VARCHAR(256),
    sana VARCHAR(256)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_query($connect, "CREATE TABLE IF NOT EXISTS texts(
    id INT(20) PRIMARY KEY,
    start VARCHAR(1024)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* defaults */
$resSettings = mysqli_query($connect, "SELECT * FROM settings WHERE id=1");
if (mysqli_num_rows($resSettings) == 0){
    mysqli_query($connect, "INSERT INTO settings (id, kino, kino2) VALUES (1, 0, 0)");
}
$resTexts = mysqli_query($connect, "SELECT * FROM texts WHERE id=1");
if (mysqli_num_rows($resTexts) == 0){
    // start matnini base64 qilib saqlaymiz
    $start_txt = "8J+RiyBBc3NhbG9tdSBhbGF5a3VtIHtuYW1lfSAgYm90aW1pemdhIHh1c2gga2VsaWJzaXouCgrinI3wn4+7IEtpbm8ga29kaW5pIHl1Ym9yaW5nLg==";
    mysqli_query($connect, "INSERT INTO texts (id, start) VALUES (1,'$start_txt')");
}

/* ===================  FAYL TIZIMI TAYYORLASH  =================== */

@mkdir("admin");
@mkdir("admin/links", 0777, true);
@mkdir("admin/zayavka", 0777, true);

$kino_id = trim(fs_read("admin/kino.txt"));
$kino = '';
if ($kino_id !== '') {
    $gc = bot('getChat', ['chat_id'=>$kino_id]);
    if ($gc && isset($gc->result->username)) {
        $kino = $gc->result->username;
    }
}
$reklamaTpl = fs_read("admin/rek.txt", "@%kino% kanali uchun maxsus joylandi! Admin: @%admin%");
$reklama = str_replace(["%kino%","%admin%"], [$kino ?: 'kino_kanali', $user], $reklamaTpl);

/* ===================  ADMIN RO‘YXATI  =================== */
$adminsTxt = fs_read("admin/admins.txt", "");
$adminsArr = array_values(array_filter(array_map('trim', explode("\n", $adminsTxt))));
$admin = array_unique(array_merge($owners, $adminsArr));

/* ===================  UPDATE QABUL QILISH  =================== */

$update = json_decode(file_get_contents('php://input'));

$message  = isset($update->message) ? $update->message : null;
$callback = isset($update->callback_query) ? $update->callback_query : null;

/* Chat-join request loglash (majburiy obuna uchun) */
if (isset($update->chat_join_request)) {
    $joinchatid   = $update->chat_join_request->chat->id ?? null;
    $qb           = $update->chat_join_request->from->id ?? null;
    $ty           = $update->chat_join_request->chat->type ?? null;

    if ($joinchatid && $qb && in_array($ty, ["channel","supergroup"])) {
        $get = fs_read("admin/zayavka/$joinchatid", "");
        if (mb_stripos($get, (string)$qb) === false) {
            fs_write("admin/zayavka/$joinchatid", trim("$get\n$qb"));
        }
    }
}

/* Inline klavishlar */
$panel = replyKeyboard([
    [['text'=>"📊 Statistika"], ['text'=>"🔍 Searching"]],
    [['text'=>"🎬 Kino qo'shish"], ['text'=>"🗑️ Kino o'chirish"]],
    [['text'=>"👨‍💼 Adminlar"], ['text'=>"💬 Kanallar"]],
]);

$cancel = replyKeyboard([
    [['text'=>"◀️ Orqaga"]]
]);

$kanallar_p = replyKeyboard([
    [['text'=>"🔷 Kanal ulash"],['text'=>"🔶 Kanal uzish"]],
    [['text'=>"💡 Kino kanal"],['text'=>"📈 Reklama"]],
    [['text'=>"🟩 Majburish a'zolik"]],
    [['text'=>"◀️ Orqaga"]]
]);

$removeKey = removeKeyboard();

/* ===================  KONTEKST O‘ZGARUVCHILAR  =================== */

$cid = $Tc = $text = $mid = $from_id = $name = $last = null;
$photo = $video = $audio = $voice = $sticker = $video_note = $animation = $caption = null;

if ($message) {
    $cid = $message->chat->id ?? null;
    $Tc  = $message->chat->type ?? null;

    $text = $message->text ?? null;
    $mid  = $message->message_id ?? null;

    $from_id = $message->from->id ?? null;
    $name    = $message->from->first_name ?? '';
    $last    = $message->from->last_name ?? '';

    if (isset($message->photo)) {
        $phs = $message->photo;
        $photo = $phs[count($phs)-1]->file_id ?? null;
    }

    if (isset($message->video)) {
        $video = $message->video;
    }
    $audio      = $message->audio->file_id    ?? null;
    $voice      = $message->voice->file_id    ?? null;
    $sticker    = $message->sticker->file_id  ?? null;
    $video_note = $message->video_note->file_id ?? null;
    $animation  = $message->animation->file_id ?? null;

    $caption    = $message->caption ?? null;
}

if ($callback) {
    $data = $callback->data ?? null;
    $qid  = $callback->id ?? null;

    $cid = $callback->message->chat->id ?? null;
    $Tc  = $callback->message->chat->type ?? null;
    $mid = $callback->message->message_id ?? null;

    $from_id = $callback->from->id ?? null;
    $name    = $callback->from->first_name ?? '';
    $last    = $callback->from->last_name ?? '';
}

/* ===================  BOT USERNAME  =================== */

$botMe = bot("getMe");
$bot = ($botMe && isset($botMe->result->username)) ? $botMe->result->username : "kino_bot";

/* ===================  FOYDALANUVCHI HOLATI  =================== */

$cid_int = $cid ? intval($cid) : 0;
$userRow = null;
if ($cid && $Tc === "private") {
    $res = mysqli_query($connect, "SELECT * FROM user_id WHERE id = '$cid_int' LIMIT 1");
    if (mysqli_num_rows($res) > 0) {
        $userRow = mysqli_fetch_assoc($res);
        mysqli_query($connect, "UPDATE user_id SET sana = '$sana | $soat' WHERE id = '$cid_int'");
    } else {
        mysqli_query($connect, "INSERT INTO user_id (id, step, sana, ban, lastmsg) VALUES ('$cid_int','0','$sana | $soat','0','')");
        $userRow = ['id'=>$cid_int,'step'=>'0','ban'=>'0','lastmsg'=>''];
    }
} elseif ($cid) {
    // group/supergroup uchun ham saqlaymiz
    $res = mysqli_query($connect, "SELECT * FROM user_id WHERE id = '$cid_int' LIMIT 1");
    if (mysqli_num_rows($res) == 0) {
        mysqli_query($connect, "INSERT INTO user_id (id, step, sana, ban, lastmsg) VALUES ('$cid_int','0','$sana | $soat','0','')");
    }
    $userRow = ['id'=>$cid_int,'step'=>'0','ban'=>'0','lastmsg'=>''];
}

$step    = $userRow['step']    ?? '0';
$ban     = intval($userRow['ban'] ?? 0);
$lastmsg = $userRow['lastmsg'] ?? '';

if ($ban === 1) exit();

/* ===================  my_chat_member: tark etganlarni belgilash  =================== */

if (isset($update->my_chat_member)) {
    $botdel   = $update->my_chat_member->new_chat_member ?? null;
    $botdelid = $update->my_chat_member->from->id ?? null;
    $userstatus = $botdel->status ?? null;
    if ($botdel && $userstatus === "kicked" && $botdelid) {
        mysqli_query($connect, "UPDATE user_id SET sana = 'tark' WHERE id = '$botdelid'");
    }
}

/* ===================  BUYRUQLAR / LOGIKA  =================== */

if ($message) {
    // settings fallback
    $st = mysqli_query($connect, "SELECT * FROM settings WHERE id=1");
    if (mysqli_num_rows($st) == 0){
        mysqli_query($connect, "INSERT INTO settings (id, kino, kino2) VALUES (1, 0, 0)");
    }
}

/* /start */
if ($text === "/start" && joinchat($cid) === true) {
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"🔎 Kodlarni qidirish",'url'=>"https://t.me/$kino"]]
    ]]);

    $setting = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM texts WHERE id = 1"));
    $start = str_replace(
        ["{name}","{time}"],
        ["<a href='tg://user?id=$cid'>".htmlspecialchars($name)."</a>", "$sana | $soat"],
        base64_decode($setting['start'])
    );
    sendMessage($cid, $start, $keyBot);
    mysqli_query($connect, "UPDATE user_id SET lastmsg = 'start', step = '0' WHERE id = '$cid_int'");
    exit();
}

/* majburiy obuna check */
if (isset($data) && $data === "check") {
    deleteMessage($cid, $mid);
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"🔎 Kodlarni qidirish",'url'=>"https://t.me/$kino"]]
    ]]);
    if (joinchat($cid) === true) {
        $setting = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM texts WHERE id = 1"));
        $start = str_replace(
            ["{name}","{time}"],
            ["<a href='tg://user?id=$cid'>".htmlspecialchars($name)."</a>", "$sana | $soat"],
            base64_decode($setting['start'])
        );
        sendMessage($cid, $start, $keyBot);
        mysqli_query($connect, "UPDATE user_id SET lastmsg = 'start', step = '0' WHERE id = '$cid_int'");
    }
    exit();
}

/* PANELGA KIRISH */
if (($text === "/panel" || $text === "/a" || $text === "/admin" || $text === "/p" || $text === "◀️ Orqaga") && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>👨🏻‍💻 Boshqaruv paneliga xush kelibsiz.</b>\n\n<i>Nimani o'zgartiramiz?</i>", $panel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg = 'panel', step = '0' WHERE id = '$cid_int'");
    @unlink("film.txt");
    exit();
}

/* 🎬 Kino qo‘shish */
if ($text === "🎬 Kino qo'shish" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>🎬 Kinoni yuboring:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step = 'movie' WHERE id = '$cid_int'");
    exit();
}

if (isset($video) && $step === "movie") {
    $file_id   = $video->file_id ?? null;
    $file_name = $video->file_name ?? ('video_'.time().'.mp4');
    fs_write("file.id", $file_id);
    fs_write("file.name", base64_encode($file_name));
    sendMessage($cid, "<b>🎬 Kinoni ma'lumotini yuboring (caption):</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step = 'caption' WHERE id = '$cid_int'");
    exit();
}

if ($step === "caption" && $text) {
    fs_write("film.caption", base64_encode($text));
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"🎞️ Kanalga yuborish",'callback_data'=>"channel"]]
    ]]);
    $file_id = fs_read("file.id");
    sendVideo($cid, $file_id, "<b>".htmlspecialchars($text)."</b> \n\n<b>$reklama</b>", $keyBot);
    mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
    exit();
}

/* Kanalga post tayyorlash */
if (isset($data) && $data === "channel") {
    deleteMessage($cid, $mid);
    sendMessage($cid, "<b>📝 Post uchun video yoki rasm yuboring:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step = 'post' WHERE id = '$cid_int'");
    exit();
}

if ($step === "post") {
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"✅ Yuborish",'callback_data'=>"sms"]]
    ]]);

    if ($video && isset($video->file_id)) {
        fs_write("post.video", $video->file_id);
        fs_write("post.type", "video");
        sendVideo($cid, $video->file_id, "<b>✅ Qabul qilindi.</b>", $keyBot);
        mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
        exit();
    } elseif ($photo) {
        fs_write("post.photo", $photo);
        fs_write("post.type", "photo");
        sendPhoto($cid, $photo, "<b>✅ Qabul qilindi.</b>", $keyBot);
        mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
        exit();
    } else {
        sendMessage($cid, "<b>⚠️ Xatolik! Video yoki rasm yuboring!</b>", null);
        exit();
    }
}

/* Kanalga yuborish (kod generatsiya + bazaga yozish) */
if (isset($data) && $data === "sms") {
    $film_id      = fs_read("file.id");
    $file_name_b  = fs_read("file.name");
    $film_caption_b = fs_read("film.caption");

    $settings = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM settings WHERE id = 1"));
    $code = intval($settings['kino']) + 1;

    $save = mysqli_query($connect, "INSERT INTO data (id, file_name, file_id, film_name, film_date) VALUES (
        '$code',
        '".mysqli_real_escape_string($connect, $file_name_b)."',
        '".mysqli_real_escape_string($connect, $film_id)."',
        '".mysqli_real_escape_string($connect, $film_caption_b)."',
        '$sana'
    )");

    mysqli_query($connect, "UPDATE settings SET kino = '$code' WHERE id = 1");

    if ($save) {
        $type = fs_read("post.type");

        if ($type === "video") {
            $videoId = fs_read("post.video");
            $mes = sendVideo("@$kino", $videoId,
                "🎬 <b>Kino kodi:</b> <code>$code</code>\n\n<b>✅ Aynan shu videoning to‘liq kinosi @$bot ga joylandi!</b>\n\n⚠️ Filmni yuklab olish uchun botga kiring va kodni kiriting!\n📎 Bot: @$bot",
                null
            );
            $msgId = $mes && isset($mes->result->message_id) ? $mes->result->message_id : null;

            if ($msgId) {
                deleteMessage($cid, $mid);
                sendMessage($cid, "✅ <b>@$kino kanaliga yuborildi!</b>\n\n🔢 Kino kodi: <code>$code</code>\n\n👀 <a href='https://t.me/$kino/$msgId'>Ko‘rish</a>", $panel);
                @unlink("file.id");
                @unlink("file.name");
                @unlink("film.caption");
                @unlink("post.type");
                @unlink("post.video");
                @unlink("post.photo");
            } else {
                sendMessage($cid, "<b>⚠️ Kanalga post yuborishda xatolik!</b>", null);
            }

        } elseif ($type === "photo") {
            $photoId = fs_read("post.photo");
            $mes = sendPhoto("@$kino", $photoId,
                "<b>🎥 Kino Nomi :</b>\n\n🎬 <b>Kino kodi:</b> <code>$code</code>\n\n<b>✅ Ushbu videoning kinosi botga joylandi, botga kodni yuboring va yuklab oling.</b>\n\n📎 Bot: @$bot",
                null
            );
            $msgId = $mes && isset($mes->result->message_id) ? $mes->result->message_id : null;

            if ($msgId) {
                deleteMessage($cid, $mid);
                sendMessage($cid, "✅ <b>@$kino kanaliga yuborildi!</b>\n\n🎬 Kino kodi: <code>$code</code>\n\n👀 <a href='https://t.me/$kino/$msgId'>Ko‘rish</a>", $panel);
                @unlink("file.id");
                @unlink("file.name");
                @unlink("film.caption");
                @unlink("post.type");
                @unlink("post.video");
                @unlink("post.photo");
            } else {
                sendMessage($cid, "<b>⚠️ Kanalga post yuborishda xatolik!</b>", null);
            }
        }
    } else {
        sendMessage($cid, "<b>⚠️ Kinoni bazaga saqlashda xatolik!</b>", null);
    }

    mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
    exit();
}

/* /set va /set2 (faqat adminlar uchun) */
if (mb_stripos((string)$text, "/set ") !== false && in_array($cid_int, $admin)) {
    $ex = intval(explode(" ", $text)[1] ?? 0);
    mysqli_query($connect, "UPDATE settings SET kino = '$ex' WHERE id = 1");
}
if (mb_stripos((string)$text, "/set2 ") !== false && in_array($cid_int, $admin)) {
    $ex = intval(explode(" ", $text)[1] ?? 0);
    mysqli_query($connect, "UPDATE settings SET kino2 = '$ex' WHERE id = 1");
}

/* 🗑️ Kino o‘chirish */
if ($text === "🗑️ Kino o'chirish" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>🗑️ Kino o‘chirish uchun kino kodini yuboring:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg = 'deleteMovie', step = 'movie-remove' WHERE id = '$cid_int'");
    exit();
}

if ($step === "movie-remove" && $text !== "🗑️ Kino o'chirish" && in_array($cid_int, $admin)) {
    $kod = intval($text);
    $res = mysqli_query($connect, "SELECT * FROM data WHERE id = '$kod'");
    $row = mysqli_fetch_assoc($res);

    if ($row) {
        mysqli_query($connect, "DELETE FROM data WHERE id = '$kod'");

        $uz = mysqli_query($connect, "SELECT * FROM settings WHERE id = 1");
        $bek = mysqli_fetch_assoc($uz);
        $ex  = intval($bek['kino2']);
        $del = $ex + 1;
        mysqli_query($connect, "UPDATE settings SET kino2 = '$del' WHERE id = 1");

        sendMessage($cid, "🗑️ <b>$kod raqamli kino olib tashlandi!</b>");
        mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "📛 <b>$kod mavjud emas!</b>\n\n🔄 Qayta urinib ko‘ring:");
    }
    exit();
}

/* 💡 Kino kanal sozlash */
if ($text === "💡 Kino kanal" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>💡 Kino kanal havolasini yoki @username ni yuboring!\n\nNa'muna: @atland_ice</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='movie_chan', step='movie_chan' WHERE id = '$cid_int'");
    exit();
}

if ($step === "movie_chan" && $text !== "💡 Kino kanal" && in_array($cid_int, $admin)) {
    $nn_id = bot('getChat', ['chat_id' => $text])->result->id ?? null;
    if ($nn_id) {
        sendMessage($cid, "<b>✅ $text (".str_replace('-100','',$nn_id).") ga o‘zgartirildi.</b>", $panel);
        fs_write("admin/kino.txt", $nn_id);
        mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "<b>⚠️ Kanal topilmadi. To‘g‘ri @username yuboring.</b>", $cancel);
    }
    exit();
}

/* 📈 Reklama matnini sozlash */
if ($text === "📈 Reklama" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>📈 Reklamani yuboring!\n\nNa'muna:</b> <pre>@%kino% kanali uchun maxsus joylandi!</pre>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='ads_set', step='ads_set' WHERE id = '$cid_int'");
    exit();
}

if ($step === "ads_set" && $text !== "📈 Reklama" && in_array($cid_int, $admin)) {
    fs_write("admin/rek.txt", $text);
    sendMessage($cid, "<b>✅ Reklama matni yangilandi.</b>", $panel);
    mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    exit();
}

/* 💬 Kanallar bo‘limi */
if ($text === "💬 Kanallar" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>🔰 Kanallar bo'limi:\n🆔 Admin: $cid</b>", $kanallar_p);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='channels' WHERE id = '$cid_int'");
    exit();
}

/* 🔷 Kanal ulash */
if ($text === "🔷 Kanal ulash" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>Majburiy obuna ulamoqchi bo'lgan kanaldan (forward) shaklida xabar olib yuboring.</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='channelsAdd', step='channel-add' WHERE id = '$cid_int'");
    exit();
}

if ($step === "channel-add" && $text !== "🔷 Kanal ulash" && in_array($cid_int, $admin)) {
    $channel_id = $message->forward_from_chat->id ?? null;
    $channel_name = '';
    if ($channel_id) {
        $gc = bot('getChat', ['chat_id'=>$channel_id]);
        $channel_name = $gc->result->title ?? 'Kanal';
        if (!getAdmin($channel_id)) {
            sendMessage($cid, "<b>⚠️ Bot ushbu kanalda admin emas</b>", $cancel);
        } else {
            sendMessage($cid, "<b>✅ $channel_name - qabul qilindi, endi havola kiriting!</b>", $cancel);
            $kanal = fs_read("admin/kanal.txt", "");
            $kanal = trim($kanal);
            $kanal = $kanal ? "$kanal\n$channel_id" : "$channel_id";
            fs_write("admin/kanal.txt", $kanal);
            fs_write("admin/channel.id", $channel_id);
            mysqli_query($connect, "UPDATE user_id SET step='url' WHERE id = '$cid_int'");
        }
    } else {
        sendMessage($cid, "<b>Kanal xabarini forward qilib yuboring.</b>", $cancel);
    }
    exit();
}

/* Forward qilingan kanal uchun havola */
if ($step === "url" && $text) {
    $channel_id = fs_read("admin/channel.id");
    if ($channel_id) {
        fs_write("admin/links/$channel_id", $text);
        @unlink("admin/channel.id");
        sendMessage($cid, "<b>✅ Qabul qilindi!</b>", $panel);
        mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "<b>⚠️ Avval kanalni forward qilib yuboring.</b>", $cancel);
    }
    exit();
}

/* 🔶 Kanal uzish */
if ($text === "🔶 Kanal uzish" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>✅ Kanallar uzildi.</b>");
    deleteFolder("admin/links");
    deleteFolder("admin/zayavka");
    @unlink("admin/kanal.txt");
    exit();
}

/* 🟩 Majburiy a'zolik ro‘yxati */
if ($text === "🟩 Majburish a'zolik" && in_array($cid_int, $admin)) {
    bot('sendMessage', [
        'chat_id'=>$cid,
        'text'=>"<b>🟩 Majburiy a'zolik kanallari:</b>\n\n".htmlspecialchars(fs_read("admin/kanal.txt","—")),
        'parse_mode'=>'html',
        'reply_markup'=>$cancel
    ]);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='channels' WHERE id = '$cid_int'");
    exit();
}

/* 🔴 Blocklash */
if ($text === "🔴 Blocklash" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>Foydalanuvchi ID raqamini kiriting:</b>\n\n<i>M-n: $cid</i>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='addblock', step='blocklash' WHERE id = '$cid_int'");
    exit();
}

if ($step === "blocklash" && $text !== "🔔 Blocklash" && in_array($cid_int, $admin)) {
    $target = intval($text);
    sendMessage($cid, "<b>✅ $target blocklandi!</b>", $panel);
    mysqli_query($connect, "UPDATE user_id SET ban = 1 WHERE id = '$target'");
    mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
    exit();
}

/* 🟢 Blockdan olish */
if ($text === "🟢 Blockdan olish" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>Foydalanuvchi ID raqamini kiriting:</b>\n\n<i>M-n: $cid</i>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='deleteBlock', step='blockdanolish' WHERE id = '$cid_int'");
    exit();
}

if ($step === "blockdanolish" && $text !== "🔕 Blockdan olish" && in_array($cid_int, $admin)) {
    $target = intval($text);
    sendMessage($cid, "<b>✅ $target blockdan olindi!</b>", $panel);
    mysqli_query($connect, "UPDATE user_id SET ban = 0 WHERE id = '$target'");
    mysqli_query($connect, "UPDATE user_id SET step = '0' WHERE id = '$cid_int'");
    exit();
}

/* ✍️ Post xabar (copyMessage) */
if ($text === "✍️ Post xabar" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>Xabaringizni yuboring:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='post_msg', step='post_send' WHERE id = '$cid_int'");
    exit();
}

if ($step === "post_send" && $text !== "✍️ Post xabar" && in_array($cid_int, $admin)) {
    mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    $msg = sendMessage($cid, "✅ <b>Xabar yuborish boshlandi!</b>", $panel)->result->message_id ?? null;
    $yuborildi = 0; $yuborilmadi = 0;
    $result = mysqli_query($connect, "SELECT * FROM user_id");
    while ($row = mysqli_fetch_assoc($result)) {
        $id = $row['id'];
        $ok = copyMessage($id, $cid, $mid)->ok ?? false;
        if ($ok) $yuborildi++; else { $yuborilmadi++; mysqli_query($connect,"UPDATE user_id SET sana='tark' WHERE id='$id'"); }
        if ($msg) editMessageText($cid, $msg, "✅ <b>Yuborildi:</b> {$yuborildi} taga\n❌ <b>Yuborilmadi:</b> {$yuborilmadi} taga");
    }
    if ($msg) deleteMessage($cid, $msg);
    sendMessage($cid, "💡 <b>Xabar yuborish tugatildi.</b>\n\n✅ <b>Yuborildi:</b> {$yuborildi} taga\n❌ <b>Yuborilmadi:</b> {$yuborilmadi} taga\n\n<b>⏰ Soat: $soat | 📆 Sana: $sana</b>", $panel);
    exit();
}

/* 📬 Forward xabar (forwardMessage) */
if ($text === "📬 Forward xabar" && in_array($cid_int, $admin)) {
    sendMessage($cid, "<b>Xabaringizni yuboring:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='post_msg', step='forward_send' WHERE id = '$cid_int'");
    exit();
}

if ($step === "forward_send" && $text !== "📬 Forward xabar" && in_array($cid_int, $admin)) {
    mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    $msg = sendMessage($cid, "✅ <b>Xabar yuborish boshlandi!</b>", $panel)->result->message_id ?? null;
    $result = mysqli_query($connect, "SELECT * FROM user_id");
    $yuborildi = 0; $yuborilmadi = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        $id = $row['id'];
        $ok = forwardMessage($cid, $id, $mid)->ok ?? false;
        if ($ok) $yuborildi++; else { $yuborilmadi++; mysqli_query($connect,"UPDATE user_id SET sana='tark' WHERE id='$id'"); }
        if ($msg) editMessageText($cid, $msg, "✅ <b>Yuborildi:</b> {$yuborildi} taga\n❌ <b>Yuborilmadi:</b> {$yuborilmadi} taga");
    }
    if ($msg) deleteMessage($cid, $msg);
    sendMessage($cid, "💡 <b>Xabar yuborish tugatildi.</b>\n\n✅ <b>Yuborildi:</b> {$yuborildi} taga\n❌ <b>Yuborilmadi:</b> {$yuborilmadi} taga\n\n<b>⏰ Soat: $soat | 📆 Sana: $sana</b>", $panel);
    exit();
}

/* 📊 Statistika */
if ($text === "📊 Statistika" && in_array($cid_int, $admin)) {
    $us    = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM user_id"));
    $tark  = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM user_id WHERE sana = 'tark'"));
    $active = $us - $tark;
    $kin   = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM data"));
    $ping  = function_exists('sys_getloadavg') ? (sys_getloadavg()[2] ?? 0) : 0;
    $rowS  = mysqli_fetch_assoc(mysqli_query($connect, "SELECT * FROM settings WHERE id = 1"));
    $code  = intval($rowS['kino']);
    $deleted = intval($rowS['kino2']);
    sendMessage($cid, "
💡 <b>O'rtacha yuklanish:</b> <code>$ping</code>

• <b>Jami a’zolar:</b> $us ta
• <b>Tark etgan a’zolar:</b> $tark ta
• <b>Faol a’zolar:</b> $active ta
—————————————
• <b>Faol kinolar:</b> $kin ta
• <b>O‘chirilgan kinolar:</b> $deleted ta
• <b>Barcha kinolar:</b> $code ta", $panel);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='stat' WHERE id = '$cid_int'");
    exit();
}

/* 👨‍💼 Adminlar menyusi */
if (($text === "👨‍💼 Adminlar" || (isset($data) && $data === "admins")) && in_array($cid_int, $admin)) {
    if (isset($data)) deleteMessage($cid, $mid);
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"➕ Yangi admin qo'shish",'callback_data'=>"add-admin"]],
        [['text'=>"📑 Ro'yxat",'callback_data'=>"list-admin"],['text'=>"🗑 O'chirish",'callback_data'=>"remove"]],
    ]]);
    sendMessage($cid, "👇🏻 <b>Quyidagilardan birini tanlang:</b>", $keyBot);
    mysqli_query($connect, "UPDATE user_id SET lastmsg='admins' WHERE id = '$cid_int'");
    exit();
}

if (isset($data) && $data === "list-admin" && in_array($cid_int, $admin)) {
    $admins = htmlspecialchars(fs_read("admin/admins.txt","—"));
    $keyBot = json_encode(['inline_keyboard'=>[
        [['text'=>"◀️ Orqaga",'callback_data'=>"admins"]],
    ]]);
    editMessageText($cid, $mid, "<b>👮 Adminlar ro'yxati:</b>\n\n$admins", $keyBot);
    exit();
}

if (isset($data) && $data === "add-admin" && in_array($cid_int, $admin)) {
    deleteMessage($cid, $mid);
    sendMessage($cid, "<b>Kerakli ID raqamni kiriting:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step='add-admin' WHERE id = '$cid_int'");
    exit();
}

if ($step === "add-admin" && $cid_int === $umidjon) {
    if (is_numeric($text) && intval($text) !== $umidjon) {
        fs_write("admin/admins.txt", trim(fs_read("admin/admins.txt")."\n".intval($text)));
        sendMessage($umidjon, "✅ <b>".intval($text)." endi bot admini.</b>", $panel);
        mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "<b>Kerakli ID raqamni kiriting:</b>");
    }
    exit();
}

if (isset($data) && $data === "remove" && in_array($cid_int, $admin)) {
    deleteMessage($cid, $mid);
    sendMessage($cid, "<b>Kerakli ID raqamni kiriting:</b>", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step='remove-admin' WHERE id = '$cid_int'");
    exit();
}

if ($step === "remove-admin" && $cid_int === $umidjon) {
    if (is_numeric($text) && intval($text) !== $umidjon) {
        $files = fs_read("admin/admins.txt","");
        $file = str_replace((string)intval($text), '', $files);
        fs_write("admin/admins.txt", $file);
        sendMessage($umidjon, "✅ <b>".intval($text)." endi botda admin emas.</b>", $panel);
        mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "<b>Kerakli ID raqamni kiriting:</b>");
    }
    exit();
}

/* 🔍 Searching */
if ($text === "🔍 Searching" && in_array($cid_int, $admin)) {
    sendMessage($cid, "🔎 Qidirilayotgan foydalanuvchi ID raqamini kiriting:", $cancel);
    mysqli_query($connect, "UPDATE user_id SET step='searching' WHERE id = '$cid_int'");
    exit();
}

if ($step === "searching" && in_array($cid_int, $admin)) {
    $searched_id = intval($text);
    $result = mysqli_query($connect, "SELECT * FROM user_id WHERE id = '$searched_id' LIMIT 1");

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $ban = intval($row['ban']);
        $banStatus = $ban ? "⛔ Blocklangan" : "✅ Blocklanmagan";
        $keyboard = [
            [['text'=>"🔴 Blocklash"], ['text'=>"🟢 Blockdan olish"]],
            [['text'=>"◀️ Orqaga"]],
        ];
        $reply_markup = json_encode(['keyboard'=>$keyboard,'resize_keyboard'=>true]);

        sendMessage($cid, "<b>🔍 Foydalanuvchi topildi!</b>\n\n👤 <b>ID:</b> <code>$searched_id</code>\n<b>Status:</b> $banStatus", $reply_markup);
        mysqli_query($connect, "UPDATE user_id SET step='0' WHERE id = '$cid_int'");
    } else {
        sendMessage($cid, "❌ Bu ID bo‘yicha foydalanuvchi topilmadi!", $cancel);
    }
    exit();
}

/* STARTDAN KEYIN KOD KIRITILGANDA (kino olish) */
if ($text && $lastmsg === "start" && $text !== "/start") {
    $son = mysqli_num_rows(mysqli_query($connect, "SELECT * FROM data"));
    if (mb_stripos($text, "/start ") !== false) {
        $parts = explode(" ", $text);
        $text = $parts[1] ?? $text;
    }
    if ($text === "/rand") {
        $text = rand(3, max(3, $son));
    }
    if (joinchat($cid) === true) {
        if (is_numeric($text)) {
            $code = intval($text);
            $res = mysqli_query($connect, "SELECT * FROM data WHERE id = '$code'");
            $row = mysqli_fetch_assoc($res);
            if (!$row) {
                sendMessage($cid, "📛 <b>$code kodli kino mavjud emas!</b>");
                exit();
            }
            $fname = base64_decode($row['film_name']);
            $f_id  = $row['file_id'];
            if (in_array($cid_int, $admin)) {
                $keyBot = json_encode(['inline_keyboard'=>[
                    [['text'=>"↗️ Do'stlarga ulashish",'url'=>"https://t.me/share/url/?url=https://t.me/$bot?start=$code"]],
                    [['text'=>"🔎 Boshqa kodlar",'url'=>"https://t.me/$kino"]],
                ]]);
            } else {
                $keyBot = json_encode(['inline_keyboard'=>[
                    [['text'=>"↗️ Do'stlarga ulashish",'url'=>"https://t.me/share/url/?url=https://t.me/$bot?start=$code"]],
                    [['text'=>"🔎 Boshqa kodlar",'url'=>"https://t.me/$kino"]],
                ]]);
            }
            sendVideo($cid, $f_id, "<b>".htmlspecialchars($fname)."</b> \n\n$reklama", $keyBot);
            exit();
        } else {
            sendMessage($cid, "<b>📛 Faqat raqamlardan foydalaning!</b>");
            exit();
        }
    }
}

/* default – hech narsa qilmaydi */
exit;

