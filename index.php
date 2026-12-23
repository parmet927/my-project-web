<?php
session_start();

// =========================================================================
// ตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL (PDO)
// เปลี่ยน $useDatabase เป็น true เมื่อสร้างฐานข้อมูลและนำเข้าไฟล์ database.sql แล้ว
// =========================================================================
$useDatabase = false;
$dbConfig = [
    'host'    => 'localhost',      // บนโฮสต์จริงให้เปลี่ยนเป็น MySQL Hostname จาก Control Panel
    'dbname'  => 'aurelia_hounds', // ชื่อฐานข้อมูล
    'user'    => 'root',           // ชื่อผู้ใช้ฐานข้อมูล
    'pass'    => '',               // รหัสผ่านฐานข้อมูล
    'charset' => 'utf8mb4',
];

$pdo = null;
$dbStatusNotice = '';

if ($useDatabase) {
    try {
        $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
        $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        $dbStatusNotice = 'ไม่สามารถเชื่อมต่อฐานข้อมูล MySQL ได้ในขณะนี้ ระบบจึงสลับมาเก็บรายการนัดหมายชั่วคราวในเซสชันแทน';
        $pdo = null;
    }
}

// =========================================================================
// ฟังก์ชันช่วยเหลือด้านความปลอดภัยและการแสดงผล
// =========================================================================
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postStr(string $key): string
{
    $val = $_POST[$key] ?? '';
    return is_string($val) ? trim($val) : '';
}

function hasLocalImage(string $relativePath): bool
{
    if (strpos($relativePath, 'images/') !== 0 || strpos($relativePath, '..') !== false) {
        return false;
    }
    return is_file(__DIR__ . '/' . $relativePath);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['recent_inquiries']) || !is_array($_SESSION['recent_inquiries'])) {
    $_SESSION['recent_inquiries'] = [];
}

// =========================================================================
// ข้อมูลสายพันธุ์สุนัข (สามารถย้ายไปดึงจากตาราง MySQL ได้ในภายหลัง)
// =========================================================================
$categories = [
    'all'       => 'ทั้งหมด',
    'companion' => 'Companion · เพื่อนคู่กาย',
    'heritage'  => 'Heritage · สายเลือดโบราณ',
    'sporting'  => 'Sporting · สง่างามปราดเปรียว',
];

$breeds = [
    [
        'id'          => 'cavalier',
        'name'        => 'Cavalier King Charles Spaniel',
        'thai_name'   => 'คาวาเลียร์ คิง ชาร์ลส์ สแปเนียล',
        'category'    => 'companion',
        'badge'       => 'Royal Heritage',
        'origin'      => 'สหราชอาณาจักร',
        'coat'        => 'Blenheim / Ruby / Tricolor',
        'lifespan'    => '12 – 15 ปี',
        'height'      => '30 – 33 ซม.',
        'tier'        => 'Private Adoption',
        'monogram'    => 'CK',
        'image'       => 'images/cavalier.jpg',
        'tagline'     => 'สายพันธุ์ขวัญใจราชสำนักยุโรป อ่อนโยน แววตานุ่มลึก และเข้ากับบ้านระดับเอ็กซ์คลูซีฟได้อย่างลงตัว',
        'temperament' => 'อ่อนหวาน สุภาพ ปรับตัวเก่ง ชอบอยู่เคียงข้างเจ้าของ',
        'care'        => 'แปรงขนสัปดาห์ละ 3–4 ครั้ง และดูแลความสะอาดบริเวณใบหูเป็นประจำ',
    ],
    [
        'id'          => 'afghan',
        'name'        => 'Afghan Hound',
        'thai_name'   => 'อัฟกัน ฮาวด์',
        'category'    => 'heritage',
        'badge'       => 'Iconic Elegance',
        'origin'      => 'อัฟกานิสถาน',
        'coat'        => 'Ivory Gold / Silken Champagne',
        'lifespan'    => '12 – 14 ปี',
        'height'      => '63 – 74 ซม.',
        'tier'        => 'By Invitation',
        'monogram'    => 'AH',
        'image'       => 'images/afghan.jpg',
        'tagline'     => 'ราชาแห่งสายสุนัขล่าเนื้อกับเส้นขนพลิ้วไหวดุจแพรไหม เปี่ยมมาดสง่าในทุกย่างก้าว',
        'temperament' => 'สุขุม เป็นตัวของตัวเอง ซื่อสัตย์และสง่างามต่อครอบครัว',
        'care'        => 'ต้องการการกรูมมิ่งและอาบน้ำด้วยผลิตภัณฑ์บำรุงขนอย่างสม่ำเสมอ พร้อมพื้นที่เดินออกกำลังกาย',
    ],
    [
        'id'          => 'samoyed',
        'name'        => 'Samoyed',
        'thai_name'   => 'ซามอยด์',
        'category'    => 'heritage',
        'badge'       => 'Pearl Lineage',
        'origin'      => 'ไซบีเรีย',
        'coat'        => 'Pure Pearl White / Biscuit',
        'lifespan'    => '12 – 14 ปี',
        'height'      => '48 – 60 ซม.',
        'tier'        => 'Private Adoption',
        'monogram'    => 'SM',
        'image'       => 'images/samoyed.jpg',
        'tagline'     => 'รอยยิ้มอันเลื่องชื่อท่ามกลางขนหนานุ่มสีขาวไข่มุก อบอุ่นและมีเสน่ห์เหนือกาลเวลา',
        'temperament' => 'เป็นมิตร ร่าเริง ฉลาด และรักกิจกรรมร่วมกับครอบครัว',
        'care'        => 'เหมาะกับพื้นที่ปรับอากาศ สางขนเป็นประจำ และใส่ใจโภชนาการเพื่อคงความเงางามของเส้นขน',
    ],
    [
        'id'          => 'poodle',
        'name'        => 'Standard Poodle',
        'thai_name'   => 'สแตนดาร์ด พุดเดิล',
        'category'    => 'sporting',
        'badge'       => 'Grand Champion Line',
        'origin'      => 'เยอรมนี · ฝรั่งเศส',
        'coat'        => 'Champagne / Obsidian Velvet',
        'lifespan'    => '12 – 15 ปี',
        'height'      => '45 – 60 ซม.',
        'tier'        => 'Private Adoption',
        'monogram'    => 'SP',
        'image'       => 'images/poodle.jpg',
        'tagline'     => 'ปัญญาเฉียบแหลมผสานท่วงท่าราวงานประติมากรรม หนึ่งในสายพันธุ์ที่ฝึกง่ายและสง่างามที่สุด',
        'temperament' => 'เฉลียวฉลาด ว่องไว สง่างาม และผูกพันกับเจ้าของสูง',
        'care'        => 'ขนร่วงน้อยมาก เหมาะกับผู้แพ้ขนง่าย ควรตัดแต่งทรงขนกับช่างมืออาชีพทุก 4–6 สัปดาห์',
    ],
    [
        'id'          => 'saluki',
        'name'        => 'Saluki',
        'thai_name'   => 'ซาลูกิ',
        'category'    => 'sporting',
        'badge'       => 'Rare Archive',
        'origin'      => 'ตะวันออกกลาง',
        'coat'        => 'Cream Feather / Warm Fawn',
        'lifespan'    => '12 – 14 ปี',
        'height'      => '58 – 71 ซม.',
        'tier'        => 'By Invitation',
        'monogram'    => 'SL',
        'image'       => 'images/saluki.jpg',
        'tagline'     => 'สายพันธุ์เก่าแก่นับพันปีแห่งท้องทะเลทราย เส้นสายเพรียวลมดุจภาพวาดชั้นครู',
        'temperament' => 'อ่อนโยน เงียบสงบในบ้าน แต่ปราดเปรียวเมื่ออยู่ในพื้นที่เปิดโล่ง',
        'care'        => 'ดูแลขนได้ง่ายกว่าสายพันธุ์ขนยาวอื่น แต่ต้องการเบาะนอนนุ่มพิเศษและรั้วรอบขอบชิด',
    ],
    [
        'id'          => 'pomeranian',
        'name'        => 'Imperial Pomeranian',
        'thai_name'   => 'ปอมเมอเรเนียน',
        'category'    => 'companion',
        'badge'       => 'Boutique Selection',
        'origin'      => 'เยอรมนี · โปแลนด์',
        'coat'        => 'Sable Gold / Snow Ivory',
        'lifespan'    => '12 – 16 ปี',
        'height'      => '18 – 24 ซม.',
        'tier'        => 'Private Adoption',
        'monogram'    => 'PM',
        'image'       => 'images/pomeranian.jpg',
        'tagline'     => 'ขนาดกะทัดรัดเปี่ยมบุคลิกมั่นใจ ขนฟูละเอียดราวอัญมณีมีชีวิตประจำเพนต์เฮาส์',
        'temperament' => 'มีชีวิตชีวา ช่างสังเกต ขี้อ้อน และรักการเป็นจุดสนใจ',
        'care'        => 'ระวังการกระโดดจากที่สูง ดูแลสุขภาพฟันและแปรงขนเพื่อป้องกันขนพันกัน',
    ],
];

// เพิ่มข้อมูลสถานะไฟล์รูปภาพจริงเพื่อส่งให้ทั้ง PHP และ JavaScript Modal
$breedMap = [];
foreach ($breeds as &$item) {
    $item['has_image'] = hasLocalImage($item['image']);
    $breedMap[$item['id']] = $item['name'];
}
unset($item);

// กรองสายพันธุ์ฝั่ง Server ด้วย PHP ($_GET['category'])
$activeCategory = isset($_GET['category']) && is_string($_GET['category']) ? $_GET['category'] : 'all';
if (!array_key_exists($activeCategory, $categories)) {
    $activeCategory = 'all';
}

$filteredBreeds = array_values(array_filter($breeds, function (array $b) use ($activeCategory): bool {
    return $activeCategory === 'all' || $b['category'] === $activeCategory;
}));

// =========================================================================
// ประมวลผลฟอร์มนัดหมายเข้าชมส่วนตัว ($_POST)
// =========================================================================
$formSuccess = '';
$formErrors  = [];
$formData    = [
    'full_name'      => '',
    'email'          => '',
    'phone'          => '',
    'breed_interest' => '',
    'visit_date'     => '',
    'notes'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && postStr('action') === 'inquiry') {
    $submittedToken = postStr('csrf_token');
    if (!hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $formErrors[] = 'รหัสความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วส่งข้อมูลใหม่อีกครั้ง';
    } else {
        $formData['full_name']      = postStr('full_name');
        $formData['email']          = postStr('email');
        $formData['phone']          = postStr('phone');
        $formData['breed_interest'] = postStr('breed_interest');
        $formData['visit_date']     = postStr('visit_date');
        $formData['notes']          = postStr('notes');

        if ($formData['full_name'] === '' || mb_strlen($formData['full_name']) < 2) {
            $formErrors[] = 'กรุณาระบุชื่อ-นามสกุลผู้ติดต่อ';
        }
        if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $formErrors[] = 'กรุณาระบุอีเมลในรูปแบบที่ถูกต้อง';
        }
        if (!array_key_exists($formData['breed_interest'], $breedMap)) {
            $formErrors[] = 'กรุณาเลือกสายพันธุ์ที่ต้องการนัดหมายเข้าชม';
        }
        if ($formData['visit_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $formData['visit_date'])) {
            $formErrors[] = 'รูปแบบวันที่นัดหมายไม่ถูกต้อง';
        }

        if (empty($formErrors)) {
            $savedMode = 'เซสชันชั่วคราว (ยังไม่ได้เปิดใช้ MySQL)';
            $breedLabel = $breedMap[$formData['breed_interest']];

            if ($pdo !== null) {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO inquiries (full_name, email, phone, breed_interest, visit_date, notes)
                         VALUES (:full_name, :email, :phone, :breed_interest, :visit_date, :notes)'
                    );
                    $stmt->execute([
                        ':full_name'      => $formData['full_name'],
                        ':email'          => $formData['email'],
                        ':phone'          => $formData['phone'],
                        ':breed_interest' => $breedLabel,
                        ':visit_date'     => $formData['visit_date'] !== '' ? $formData['visit_date'] : null,
                        ':notes'          => $formData['notes'],
                    ]);
                    $savedMode = 'ฐานข้อมูล MySQL เรียบร้อยแล้ว';
                } catch (PDOException $ex) {
                    $savedMode = 'เซสชันชั่วคราว (บันทึก MySQL ไม่สำเร็จ โปรดตรวจสอบตาราง inquiries)';
                }
            }

            // เก็บเฉพาะประวัติการส่งของผู้ใช้ปัจจุบันใน Session เพื่อความเป็นส่วนตัว
            array_unshift($_SESSION['recent_inquiries'], [
                'full_name'  => $formData['full_name'],
                'breed'      => $breedLabel,
                'visit_date' => $formData['visit_date'] !== '' ? $formData['visit_date'] : 'รอเจ้าหน้าที่ยืนยันวัน',
                'created_at' => date('d/m/Y H:i'),
                'mode'       => $savedMode,
            ]);
            $_SESSION['recent_inquiries'] = array_slice($_SESSION['recent_inquiries'], 0, 5);

            $formSuccess = 'ได้รับคำขอนัดหมายของ ' . $formData['full_name'] . ' สำหรับสายพันธุ์ ' . $breedLabel . ' แล้ว (บันทึกใน' . $savedMode . ')';
            $formData = [
                'full_name'      => '',
                'email'          => '',
                'phone'          => '',
                'breed_interest' => '',
                'visit_date'     => '',
                'notes'          => '',
            ];
        }
    }
}

$pillars = [
    [
        'num'   => '01',
        'title' => 'Verified Pedigree & Genetics',
        'desc'  => 'คัดสรรสายเลือดแท้พร้อมใบรับรองประวัติสุขภาพและผลตรวจโรคทางพันธุกรรมเฉพาะสายพันธุ์ก่อนส่งมอบทุกเคส',
    ],
    [
        'num'   => '02',
        'title' => 'Bespoke Nutrition & Grooming',
        'desc'  => 'วางแผนโภชนาการเฉพาะรายตัวและโปรแกรมบำรุงขนด้วยผลิตภัณฑ์อ่อนโยนระดับซาลอนสำหรับสุนัขชั้นนำ',
    ],
    [
        'num'   => '03',
        'title' => 'Private Concierge Service',
        'desc'  => 'เปิดรับเข้าชมแบบส่วนตัวเท่านั้น พร้อมบริการดูแลหลังการรับเลี้ยงและคำปรึกษาจากผู้เชี่ยวชาญตลอดช่วงวัย',
    ],
];

$testimonials = [
    [
        'quote'  => 'บรรยากาศและการให้คำปรึกษาประณีตมากค่ะ เราได้น้อง Cavalier ที่สุขุม แข็งแรง และเข้ากับครอบครัวได้อย่างเป็นธรรมชาติตั้งแต่วันแรก',
        'author' => 'คุณพิมพ์ชนก ว.',
        'role'   => 'เจ้าของ Cavalier King Charles Spaniel · กรุงเทพฯ',
    ],
    [
        'quote'  => 'ประทับใจตั้งแต่เอกสารประวัติสายเลือดไปจนถึงคำแนะนำเรื่องการดูแลเส้นขน Standard Poodle แบบละเอียดจริงใจครับ',
        'author' => 'คุณธนกฤต ส.',
        'role'   => 'เจ้าของ Standard Poodle · นนทบุรี',
    ],
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AURELIA HOUNDS — Maison of Distinguished Canine Lineage</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Montserrat:wght@300;400;500;600&family=Noto+Sans+Thai:wght@300;400;500;600&family=Noto+Serif+Thai:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-obsidian: #0b0a08;
      --bg-surface: #13110e;
      --bg-elevated: #1a1712;
      --gold: #c9a96e;
      --gold-soft: #e0c896;
      --gold-dim: rgba(201, 169, 110, 0.22);
      --gold-line: rgba(201, 169, 110, 0.34);
      --ivory: #f5efe4;
      --muted: #a69d8f;
      --danger: #d98276;
      --success: #8ab895;
      --font-serif: 'Cormorant Garamond', 'Noto Serif Thai', Georgia, serif;
      --font-sans: 'Montserrat', 'Noto Sans Thai', system-ui, sans-serif;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }

    body {
      background:
        radial-gradient(ellipse 80% 50% at 50% -10%, rgba(201, 169, 110, 0.12), transparent 65%),
        var(--bg-obsidian);
      color: var(--ivory);
      font-family: var(--font-sans);
      font-weight: 300;
      line-height: 1.7;
      min-height: 100vh;
      overflow-x: hidden;
    }

    a { color: inherit; text-decoration: none; }
    img { display: block; max-width: 100%; }

    .container {
      width: min(1220px, 92%);
      margin: 0 auto;
    }

    /* Header / Navbar */
    .navbar {
      position: sticky;
      top: 0;
      z-index: 100;
      background: rgba(11, 10, 8, 0.84);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--gold-dim);
    }

    .nav-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      height: 82px;
      gap: 24px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
      letter-spacing: 0.24em;
    }

    .brand-mark {
      width: 38px;
      height: 38px;
      border: 1px solid var(--gold-line);
      display: grid;
      place-items: center;
      font-family: var(--font-serif);
      font-size: 1.05rem;
      color: var(--gold);
      transform: rotate(45deg);
      flex-shrink: 0;
    }

    .brand-mark span { transform: rotate(-45deg); }

    .brand-text strong {
      display: block;
      font-family: var(--font-serif);
      font-size: 1.25rem;
      font-weight: 500;
      letter-spacing: 0.26em;
      line-height: 1.1;
      color: var(--ivory);
    }

    .brand-text small {
      display: block;
      font-size: 0.62rem;
      letter-spacing: 0.34em;
      text-transform: uppercase;
      color: var(--gold);
      margin-top: 3px;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 32px;
      font-size: 0.78rem;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: var(--muted);
    }

    .nav-links a {
      position: relative;
      transition: color 0.25s ease;
    }

    .nav-links a:hover { color: var(--gold-soft); }

    .nav-cta {
      padding: 10px 22px;
      border: 1px solid var(--gold-line);
      color: var(--gold-soft) !important;
      font-size: 0.72rem;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .nav-cta:hover {
      background: var(--gold);
      color: var(--bg-obsidian) !important;
    }

    .nav-toggle {
      display: none;
      background: transparent;
      border: 1px solid var(--gold-dim);
      color: var(--gold);
      padding: 8px 12px;
      cursor: pointer;
      font-size: 0.9rem;
    }

    /* Buttons */
    .btn-primary, .btn-outline {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 14px 30px;
      font-family: var(--font-sans);
      font-size: 0.76rem;
      font-weight: 500;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .btn-primary {
      background: linear-gradient(135deg, #d7ba83, #b89251);
      color: #110f0c;
      border: 1px solid var(--gold);
    }

    .btn-primary:hover {
      background: linear-gradient(135deg, #e5cc9a, #c9a96e);
      transform: translateY(-2px);
      box-shadow: 0 12px 30px rgba(201, 169, 110, 0.2);
    }

    .btn-outline {
      background: transparent;
      color: var(--ivory);
      border: 1px solid var(--gold-line);
    }

    .btn-outline:hover {
      border-color: var(--gold);
      color: var(--gold-soft);
      transform: translateY(-2px);
    }

    /* Eyebrow & Headings */
    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 14px;
      font-size: 0.7rem;
      letter-spacing: 0.3em;
      text-transform: uppercase;
      color: var(--gold);
      margin-bottom: 18px;
    }

    .eyebrow::before {
      content: '';
      width: 34px;
      height: 1px;
      background: var(--gold);
    }

    h1, h2, h3 {
      font-family: var(--font-serif);
      font-weight: 400;
      letter-spacing: 0.03em;
    }

    /* Hero */
    .hero {
      padding: 100px 0 84px;
      position: relative;
      border-bottom: 1px solid var(--gold-dim);
    }

    .hero-grid {
      display: grid;
      grid-template-columns: 1.25fr 0.75fr;
      gap: 56px;
      align-items: center;
    }

    .hero h1 {
      font-size: clamp(2.6rem, 5.2vw, 4.7rem);
      line-height: 1.08;
      margin-bottom: 24px;
      color: var(--ivory);
    }

    .hero h1 em {
      font-style: italic;
      color: var(--gold-soft);
    }

    .hero-desc {
      max-width: 560px;
      color: var(--muted);
      font-size: 1rem;
      margin-bottom: 38px;
    }

    .hero-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
    }

    .hero-crest-card {
      border: 1px solid var(--gold-line);
      background: linear-gradient(160deg, rgba(26, 23, 18, 0.96), rgba(11, 10, 8, 0.96));
      padding: 46px 34px;
      text-align: center;
      position: relative;
    }

    .hero-crest-card::before {
      content: '';
      position: absolute;
      inset: 10px;
      border: 1px solid var(--gold-dim);
      pointer-events: none;
    }

    .hero-crest-card svg {
      width: 112px;
      height: 112px;
      margin: 0 auto 22px;
    }

    .hero-crest-card p {
      font-family: var(--font-serif);
      font-size: 1.3rem;
      color: var(--gold-soft);
      font-style: italic;
      margin-bottom: 10px;
    }

    .hero-crest-card span {
      display: block;
      font-size: 0.72rem;
      letter-spacing: 0.25em;
      text-transform: uppercase;
      color: var(--muted);
    }

    /* Metrics Strip */
    .metrics {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      border-top: 1px solid var(--gold-dim);
      margin-top: 68px;
      padding-top: 34px;
      gap: 24px;
    }

    .metric strong {
      display: block;
      font-family: var(--font-serif);
      font-size: 2.2rem;
      font-weight: 400;
      color: var(--gold-soft);
      line-height: 1.1;
    }

    .metric span {
      font-size: 0.8rem;
      color: var(--muted);
      letter-spacing: 0.06em;
    }

    /* Section spacing */
    section { padding: 92px 0; }

    .section-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 28px;
      flex-wrap: wrap;
      margin-bottom: 48px;
    }

    .section-head h2 {
      font-size: clamp(2rem, 3.6vw, 3.1rem);
      line-height: 1.15;
    }

    .section-head p {
      max-width: 440px;
      color: var(--muted);
      font-size: 0.94rem;
    }

    /* Category Filter Tabs (PHP GET) */
    .filter-bar {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 42px;
      padding-bottom: 18px;
      border-bottom: 1px solid var(--gold-dim);
    }

    .filter-tab {
      padding: 10px 20px;
      border: 1px solid var(--gold-dim);
      font-size: 0.74rem;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: var(--muted);
      transition: all 0.25s ease;
    }

    .filter-tab:hover {
      border-color: var(--gold-line);
      color: var(--ivory);
    }

    .filter-tab.active {
      background: var(--gold);
      border-color: var(--gold);
      color: var(--bg-obsidian);
      font-weight: 500;
    }

    /* Breed Cards */
    .breed-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 28px;
    }

    .breed-card {
      background: var(--bg-surface);
      border: 1px solid var(--gold-dim);
      display: flex;
      flex-direction: column;
      transition: transform 0.35s ease, border-color 0.35s ease;
    }

    .breed-card:hover {
      transform: translateY(-6px);
      border-color: var(--gold-line);
    }

    .breed-media {
      position: relative;
      aspect-ratio: 4 / 3;
      overflow: hidden;
      border-bottom: 1px solid var(--gold-dim);
      background: linear-gradient(145deg, #1b1711, #0d0b09);
    }

    .breed-media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.6s ease;
    }

    .breed-card:hover .breed-media img { transform: scale(1.04); }

    .svg-placeholder {
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 24px;
      text-align: center;
      position: relative;
    }

    .svg-placeholder::after {
      content: '';
      position: absolute;
      inset: 14px;
      border: 1px solid rgba(201, 169, 110, 0.18);
      pointer-events: none;
    }

    .svg-monogram {
      font-family: var(--font-serif);
      font-size: 3.4rem;
      letter-spacing: 0.14em;
      color: var(--gold);
      line-height: 1;
      margin-bottom: 10px;
    }

    .svg-hint {
      font-size: 0.68rem;
      letter-spacing: 0.18em;
      color: var(--muted);
      text-transform: uppercase;
    }

    .badge {
      position: absolute;
      top: 16px;
      left: 16px;
      padding: 5px 12px;
      background: rgba(11, 10, 8, 0.85);
      border: 1px solid var(--gold-line);
      font-size: 0.62rem;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      color: var(--gold-soft);
      z-index: 2;
    }

    .breed-body {
      padding: 26px;
      display: flex;
      flex-direction: column;
      flex: 1;
    }

    .breed-origin {
      font-size: 0.68rem;
      letter-spacing: 0.22em;
      text-transform: uppercase;
      color: var(--gold);
      margin-bottom: 8px;
    }

    .breed-body h3 {
      font-size: 1.55rem;
      line-height: 1.2;
      color: var(--ivory);
      margin-bottom: 4px;
    }

    .breed-thai {
      font-size: 0.86rem;
      color: var(--gold-soft);
      opacity: 0.85;
      margin-bottom: 14px;
    }

    .breed-tagline {
      font-size: 0.88rem;
      color: var(--muted);
      margin-bottom: 22px;
      flex: 1;
    }

    .breed-meta {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      padding: 14px 0;
      border-top: 1px solid var(--gold-dim);
      border-bottom: 1px solid var(--gold-dim);
      margin-bottom: 20px;
      font-size: 0.78rem;
    }

    .breed-meta span {
      display: block;
      font-size: 0.64rem;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: var(--muted);
    }

    .breed-card-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    .tier-label {
      font-size: 0.68rem;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: var(--gold-soft);
    }

    .btn-link {
      background: none;
      border: none;
      color: var(--ivory);
      font-family: var(--font-sans);
      font-size: 0.72rem;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      cursor: pointer;
      padding-bottom: 3px;
      border-bottom: 1px solid var(--gold);
      transition: color 0.25s ease;
    }

    .btn-link:hover { color: var(--gold-soft); }

    /* Atelier Pillars */
    .atelier {
      background: var(--bg-surface);
      border-top: 1px solid var(--gold-dim);
      border-bottom: 1px solid var(--gold-dim);
    }

    .pillar-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 32px;
    }

    .pillar-card {
      padding: 36px 30px;
      border: 1px solid var(--gold-dim);
      background: var(--bg-obsidian);
    }

    .pillar-num {
      font-family: var(--font-serif);
      font-size: 2.3rem;
      color: var(--gold);
      margin-bottom: 16px;
      line-height: 1;
    }

    .pillar-card h3 {
      font-size: 1.4rem;
      margin-bottom: 12px;
      color: var(--ivory);
    }

    .pillar-card p {
      font-size: 0.9rem;
      color: var(--muted);
    }

    /* Testimonials */
    .quote-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 32px;
    }

    .quote-card {
      padding: 38px;
      border-left: 2px solid var(--gold);
      background: var(--bg-surface);
    }

    .quote-card blockquote {
      font-family: var(--font-serif);
      font-size: 1.38rem;
      font-style: italic;
      line-height: 1.55;
      color: var(--ivory);
      margin-bottom: 18px;
    }

    .quote-card strong {
      display: block;
      font-size: 0.85rem;
      color: var(--gold-soft);
      font-weight: 500;
    }

    .quote-card span {
      font-size: 0.78rem;
      color: var(--muted);
    }

    /* Inquiry Form */
    .concierge {
      background: linear-gradient(180deg, var(--bg-obsidian), #100e0b);
      border-top: 1px solid var(--gold-dim);
    }

    .concierge-grid {
      display: grid;
      grid-template-columns: 0.9fr 1.1fr;
      gap: 56px;
      align-items: start;
    }

    .concierge-info h2 {
      font-size: clamp(2rem, 3.4vw, 2.9rem);
      margin-bottom: 18px;
      line-height: 1.15;
    }

    .concierge-info p {
      color: var(--muted);
      margin-bottom: 26px;
      font-size: 0.95rem;
    }

    .contact-list {
      list-style: none;
      border-top: 1px solid var(--gold-dim);
    }

    .contact-list li {
      padding: 16px 0;
      border-bottom: 1px solid var(--gold-dim);
      font-size: 0.88rem;
      display: flex;
      justify-content: space-between;
      gap: 16px;
    }

    .contact-list span {
      color: var(--gold);
      font-size: 0.72rem;
      letter-spacing: 0.18em;
      text-transform: uppercase;
    }

    .inquiry-panel {
      background: var(--bg-surface);
      border: 1px solid var(--gold-line);
      padding: 40px;
    }

    .alert {
      padding: 14px 18px;
      margin-bottom: 24px;
      font-size: 0.88rem;
      border: 1px solid transparent;
    }

    .alert-success {
      background: rgba(138, 184, 149, 0.1);
      border-color: rgba(138, 184, 149, 0.45);
      color: #c7e6ce;
    }

    .alert-error {
      background: rgba(217, 130, 118, 0.1);
      border-color: rgba(217, 130, 118, 0.45);
      color: #f3c1b9;
    }

    .alert-error ul { margin-left: 18px; }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }

    .form-group { margin-bottom: 20px; }
    .form-group.full { grid-column: 1 / -1; }

    label {
      display: block;
      font-size: 0.72rem;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      color: var(--gold-soft);
      margin-bottom: 8px;
    }

    input, select, textarea {
      width: 100%;
      padding: 13px 15px;
      background: var(--bg-obsidian);
      border: 1px solid var(--gold-dim);
      color: var(--ivory);
      font-family: var(--font-sans);
      font-size: 0.9rem;
      transition: border-color 0.25s ease;
    }

    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: var(--gold);
    }

    textarea { resize: vertical; min-height: 98px; }

    /* Recent session inquiries */
    .recent-box {
      margin-top: 32px;
      padding-top: 24px;
      border-top: 1px solid var(--gold-dim);
    }

    .recent-box h4 {
      font-family: var(--font-serif);
      font-size: 1.2rem;
      color: var(--gold-soft);
      margin-bottom: 12px;
    }

    .recent-item {
      padding: 12px 14px;
      background: var(--bg-obsidian);
      border: 1px solid var(--gold-dim);
      margin-bottom: 10px;
      font-size: 0.82rem;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
    }

    .recent-item span { color: var(--muted); }

    /* Modal */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(5, 4, 3, 0.86);
      backdrop-filter: blur(8px);
      z-index: 500;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .modal-backdrop.open { display: flex; }

    .modal {
      width: min(720px, 100%);
      max-height: 92vh;
      overflow-y: auto;
      background: var(--bg-surface);
      border: 1px solid var(--gold-line);
      position: relative;
    }

    .modal-close {
      position: absolute;
      top: 14px;
      right: 16px;
      z-index: 5;
      width: 36px;
      height: 36px;
      background: rgba(11, 10, 8, 0.88);
      border: 1px solid var(--gold-line);
      color: var(--gold-soft);
      font-size: 1.2rem;
      cursor: pointer;
    }

    .modal-media {
      aspect-ratio: 16 / 9;
      background: linear-gradient(145deg, #1b1711, #0d0b09);
      border-bottom: 1px solid var(--gold-dim);
      overflow: hidden;
    }

    .modal-media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .modal-content { padding: 32px; }
    .modal-content h3 { font-size: 2rem; margin-bottom: 6px; }
    .modal-sub { color: var(--gold-soft); margin-bottom: 18px; font-size: 0.92rem; }
    .modal-desc { color: var(--muted); margin-bottom: 22px; font-size: 0.94rem; }

    .modal-specs {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 14px;
      margin-bottom: 26px;
      padding: 18px;
      background: var(--bg-obsidian);
      border: 1px solid var(--gold-dim);
    }

    .modal-specs div strong {
      display: block;
      font-size: 0.65rem;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      color: var(--gold);
      margin-bottom: 4px;
    }

    .modal-specs div span { font-size: 0.88rem; color: var(--ivory); }

    /* Footer */
    footer {
      border-top: 1px solid var(--gold-dim);
      padding: 40px 0;
      font-size: 0.78rem;
      color: var(--muted);
    }

    .footer-inner {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
    }

    /* Responsive */
    @media (max-width: 980px) {
      .hero-grid, .concierge-grid { grid-template-columns: 1fr; }
      .breed-grid, .pillar-grid { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 680px) {
      .nav-toggle { display: block; }
      .nav-links {
        display: none;
        position: absolute;
        top: 82px;
        left: 0;
        right: 0;
        background: #0d0b09;
        border-bottom: 1px solid var(--gold-dim);
        flex-direction: column;
        padding: 24px;
        gap: 18px;
      }
      .nav-links.open { display: flex; }
      .breed-grid, .pillar-grid, .quote-grid, .form-grid, .metrics, .modal-specs {
        grid-template-columns: 1fr;
      }
      .inquiry-panel { padding: 26px; }
      section { padding: 68px 0; }
      .hero { padding: 64px 0; }
    }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="navbar">
    <div class="container nav-inner">
      <a href="index.php" class="brand">
        <div class="brand-mark"><span>A</span></div>
        <div class="brand-text">
          <strong>AURELIA</strong>
          <small>Hounds &amp; Lineage</small>
        </div>
      </a>

      <button class="nav-toggle" id="navToggle" type="button" aria-label="เปิดเมนู">☰</button>

      <nav class="nav-links" id="navLinks">
        <a href="#collection">Collection</a>
        <a href="#atelier">The Atelier</a>
        <a href="#voices">Testimonials</a>
        <a href="#concierge" class="nav-cta">นัดหมายส่วนตัว</a>
      </nav>
    </div>
  </header>

  <!-- Hero -->
  <section class="hero">
    <div class="container">
      <div class="hero-grid">
        <div>
          <div class="eyebrow">Maison of Distinguished Canine Lineage</div>
          <h1>สุนัขสายเลือดเลอค่า <em>เหนือระดับ</em> สำหรับผู้หลงใหลความสง่างาม</h1>
          <p class="hero-desc">
            AURELIA HOUNDS คัดสรรสายพันธุ์สุนัขระดับเอกสิทธิ์ที่ผสานความงดงาม สุขภาพแข็งแรง และอุปนิสัยอ่อนโยน พร้อมการดูแลแบบเฉพาะบุคคลตั้งแต่แรกพบ
          </p>
          <div class="hero-actions">
            <a href="#collection" class="btn-primary">สำรวจคอลเลกชัน</a>
            <a href="#concierge" class="btn-outline">ติดต่อผู้เชี่ยวชาญ</a>
          </div>
        </div>

        <div class="hero-crest-card">
          <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <polygon points="60,8 108,60 60,112 12,60" stroke="#c9a96e" stroke-width="1.2"/>
            <polygon points="60,18 98,60 60,102 22,60" stroke="#c9a96e" stroke-opacity="0.4" stroke-width="0.9"/>
            <circle cx="60" cy="60" r="24" stroke="#e0c896" stroke-width="1"/>
            <text x="60" y="69" text-anchor="middle" fill="#e0c896" font-family="Georgia, serif" font-size="28" letter-spacing="2">A</text>
          </svg>
          <p>“Grace, Pedigree &amp; Quiet Devotion”</p>
          <span>Private Gallery · Bangkok</span>
        </div>
      </div>

      <div class="metrics">
        <div class="metric">
          <strong>0<?= e(count($breeds)) ?></strong>
          <span>สายพันธุ์คัดสรรระดับเอกสิทธิ์</span>
        </div>
        <div class="metric">
          <strong>100%</strong>
          <span>ประวัติสายเลือดและตรวจสุขภาพรับรอง</span>
        </div>
        <div class="metric">
          <strong>Private</strong>
          <span>เปิดรับเข้าชมแบบนัดหมายล่วงหน้าเท่านั้น</span>
        </div>
      </div>
    </div>
  </section>

  <!-- Collection -->
  <section id="collection">
    <div class="container">
      <div class="section-head">
        <div>
          <div class="eyebrow">Signature Collection</div>
          <h2>คอลเลกชันสายพันธุ์อันโดดเด่น</h2>
        </div>
        <p>เลือกกรองตามกลุ่มสายพันธุ์ผ่านระบบฝั่งเซิร์ฟเวอร์ (PHP) และคลิกดูรายละเอียดเชิงลึกของแต่ละสายพันธุ์ได้ทันที</p>
      </div>

      <div class="filter-bar">
        <?php foreach ($categories as $key => $label): ?>
          <a href="?category=<?= e($key) ?>#collection"
             class="filter-tab <?= $activeCategory === $key ? 'active' : '' ?>">
            <?= e($label) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="breed-grid">
        <?php foreach ($filteredBreeds as $breed): ?>
          <article class="breed-card">
            <div class="breed-media">
              <span class="badge"><?= e($breed['badge']) ?></span>
              <?php if ($breed['has_image']): ?>
                <img src="<?= e($breed['image']) ?>" alt="<?= e($breed['name']) ?>">
              <?php else: ?>
                <div class="svg-placeholder">
                  <div class="svg-monogram"><?= e($breed['monogram']) ?></div>
                  <div class="svg-hint">วางรูปที่ <?= e($breed['image']) ?></div>
                </div>
              <?php endif; ?>
            </div>

            <div class="breed-body">
              <div class="breed-origin"><?= e($breed['origin']) ?></div>
              <h3><?= e($breed['name']) ?></h3>
              <div class="breed-thai"><?= e($breed['thai_name']) ?></div>
              <p class="breed-tagline"><?= e($breed['tagline']) ?></p>

              <div class="breed-meta">
                <div>
                  <span>Coat Shade</span>
                  <?= e($breed['coat']) ?>
                </div>
                <div>
                  <span>Height</span>
                  <?= e($breed['height']) ?>
                </div>
              </div>

              <div class="breed-card-footer">
                <span class="tier-label"><?= e($breed['tier']) ?></span>
                <button type="button" class="btn-link" data-breed-id="<?= e($breed['id']) ?>">
                  ดูรายละเอียด →
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- The Atelier -->
  <section id="atelier" class="atelier">
    <div class="container">
      <div class="section-head">
        <div>
          <div class="eyebrow">The Atelier Standards</div>
          <h2>มาตรฐานการดูแลที่เหนือความคาดหมาย</h2>
        </div>
        <p>ทุกรายละเอียดตั้งแต่โภชนาการ สภาพแวดล้อม ไปจนถึงการตรวจสุขภาพ ถูกออกแบบภายใต้ความประณีตสูงสุด</p>
      </div>

      <div class="pillar-grid">
        <?php foreach ($pillars as $pillar): ?>
          <div class="pillar-card">
            <div class="pillar-num"><?= e($pillar['num']) ?></div>
            <h3><?= e($pillar['title']) ?></h3>
            <p><?= e($pillar['desc']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Testimonials -->
  <section id="voices">
    <div class="container">
      <div class="section-head">
        <div>
          <div class="eyebrow">Collector Voices</div>
          <h2>ความประทับใจจากครอบครัวของเรา</h2>
        </div>
      </div>

      <div class="quote-grid">
        <?php foreach ($testimonials as $t): ?>
          <div class="quote-card">
            <blockquote>“<?= e($t['quote']) ?>”</blockquote>
            <strong><?= e($t['author']) ?></strong>
            <span><?= e($t['role']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Private Concierge Form (PHP POST + Optional MySQL) -->
  <section id="concierge" class="concierge">
    <div class="container">
      <div class="concierge-grid">
        <div class="concierge-info">
          <div class="eyebrow">Private Viewing</div>
          <h2>นัดหมายเข้าชมแบบส่วนตัว</h2>
          <p>
            กรอกข้อมูลด้านขวาเพื่อให้ทีมที่ปรึกษาติดต่อกลับและจัดเตรียมเวลาการเข้าชมส่วนตัว ฟอร์มนี้ทำงานด้วย PHP จริง พร้อมระบบป้องกัน CSRF และรองรับการเชื่อมต่อไปยังฐานข้อมูล MySQL ได้ทันที
          </p>

          <ul class="contact-list">
            <li><span>Location</span> สุขุมวิท, กรุงเทพมหานคร</li>
            <li><span>Hours</span> อังคาร – อาทิตย์ (10:00 – 19:00 น.)</li>
            <li><span>Database</span> <?= $pdo !== null ? 'เชื่อมต่อ MySQL แล้ว' : 'โหมดสาธิต (Session)' ?></li>
          </ul>
        </div>

        <div class="inquiry-panel">
          <?php if ($dbStatusNotice !== ''): ?>
            <div class="alert alert-error"><?= e($dbStatusNotice) ?></div>
          <?php endif; ?>

          <?php if ($formSuccess !== ''): ?>
            <div class="alert alert-success"><?= e($formSuccess) ?></div>
          <?php endif; ?>

          <?php if (!empty($formErrors)): ?>
            <div class="alert alert-error">
              <ul>
                <?php foreach ($formErrors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="index.php#concierge" novalidate>
            <input type="hidden" name="action" value="inquiry">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="form-grid">
              <div class="form-group">
                <label for="full_name">ชื่อ - นามสกุล *</label>
                <input id="full_name" name="full_name" type="text" required
                       value="<?= e($formData['full_name']) ?>" placeholder="เช่น คุณกิตติพงศ์ ร.">
              </div>

              <div class="form-group">
                <label for="email">อีเมลติดต่อ *</label>
                <input id="email" name="email" type="email" required
                       value="<?= e($formData['email']) ?>" placeholder="name@example.com">
              </div>

              <div class="form-group">
                <label for="phone">เบอร์โทรศัพท์</label>
                <input id="phone" name="phone" type="tel"
                       value="<?= e($formData['phone']) ?>" placeholder="08X-XXX-XXXX">
              </div>

              <div class="form-group">
                <label for="visit_date">วันที่สะดวกเข้าชม</label>
                <input id="visit_date" name="visit_date" type="date"
                       value="<?= e($formData['visit_date']) ?>">
              </div>

              <div class="form-group full">
                <label for="breed_interest">สายพันธุ์ที่สนใจ *</label>
                <select id="breed_interest" name="breed_interest" required>
                  <option value="">— เลือกสายพันธุ์ที่ต้องการเข้าชม —</option>
                  <?php foreach ($breeds as $breed): ?>
                    <option value="<?= e($breed['id']) ?>"
                      <?= $formData['breed_interest'] === $breed['id'] ? 'selected' : '' ?>>
                      <?= e($breed['name']) ?> (<?= e($breed['thai_name']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group full">
                <label for="notes">รายละเอียดเพิ่มเติม</label>
                <textarea id="notes" name="notes" placeholder="ระบุช่วงเวลาที่สะดวก หรือคำถามเพิ่มเติมเกี่ยวกับสายพันธุ์"><?= e($formData['notes']) ?></textarea>
              </div>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;">ส่งคำขอนัดหมายส่วนตัว</button>
          </form>

          <?php if (!empty($_SESSION['recent_inquiries'])): ?>
            <div class="recent-box">
              <h4>รายการนัดหมายล่าสุดของคุณ (<?= e(count($_SESSION['recent_inquiries'])) ?>)</h4>
              <?php foreach ($_SESSION['recent_inquiries'] as $rec): ?>
                <div class="recent-item">
                  <div>
                    <strong><?= e($rec['breed']) ?></strong>
                    <span>· <?= e($rec['full_name']) ?></span>
                  </div>
                  <span><?= e($rec['visit_date']) ?> (<?= e($rec['created_at']) ?>)</span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <div class="container footer-inner">
      <div>© <?= e(date('Y')) ?> AURELIA HOUNDS. All rights reserved.</div>
      <div>Powered by PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> · Crafted in Quiet Luxury</div>
    </div>
  </footer>

  <!-- Breed Detail Modal -->
  <div class="modal-backdrop" id="breedModal" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <button type="button" class="modal-close" id="modalClose" aria-label="ปิดหน้าต่าง">×</button>
      <div class="modal-media" id="modalMedia"></div>
      <div class="modal-content">
        <div class="eyebrow" id="modalBadge">Heritage</div>
        <h3 id="modalTitle">Breed Name</h3>
        <div class="modal-sub" id="modalThai">ชื่อภาษาไทย</div>
        <p class="modal-desc" id="modalDesc"></p>

        <div class="modal-specs">
          <div><strong>Origin</strong><span id="modalOrigin"></span></div>
          <div><strong>Coat Shade</strong><span id="modalCoat"></span></div>
          <div><strong>Lifespan</strong><span id="modalLife"></span></div>
          <div><strong>Height</strong><span id="modalHeight"></span></div>
          <div><strong>Temperament</strong><span id="modalTemp"></span></div>
          <div><strong>Care Guide</strong><span id="modalCare"></span></div>
        </div>

        <button type="button" class="btn-primary" id="modalBookBtn" style="width:100%;">
          นัดหมายเข้าชมสายพันธุ์นี้
        </button>
      </div>
    </div>
  </div>

  <script>
    const breedsData = <?= json_encode($breeds, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    // Mobile nav toggle
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    navToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
    navLinks.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => navLinks.classList.remove('open'));
    });

    // Modal handling
    const modalBackdrop = document.getElementById('breedModal');
    const modalClose = document.getElementById('modalClose');
    const modalMedia = document.getElementById('modalMedia');
    const modalBookBtn = document.getElementById('modalBookBtn');
    const breedSelect = document.getElementById('breed_interest');
    let selectedBreedId = '';

    function closeModal() {
      modalBackdrop.classList.remove('open');
      modalBackdrop.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('[data-breed-id]').forEach(btn => {
      btn.addEventListener('click', () => {
        const breed = breedsData.find(b => b.id === btn.dataset.breedId);
        if (!breed) return;
        selectedBreedId = breed.id;

        modalMedia.innerHTML = '';
        if (breed.has_image) {
          const img = document.createElement('img');
          img.src = breed.image;
          img.alt = breed.name;
          modalMedia.appendChild(img);
        } else {
          const box = document.createElement('div');
          box.className = 'svg-placeholder';
          const mono = document.createElement('div');
          mono.className = 'svg-monogram';
          mono.textContent = breed.monogram;
          const hint = document.createElement('div');
          hint.className = 'svg-hint';
          hint.textContent = 'วางรูปที่ ' + breed.image;
          box.append(mono, hint);
          modalMedia.appendChild(box);
        }

        document.getElementById('modalBadge').textContent = breed.badge;
        document.getElementById('modalTitle').textContent = breed.name;
        document.getElementById('modalThai').textContent = breed.thai_name;
        document.getElementById('modalDesc').textContent = breed.tagline;
        document.getElementById('modalOrigin').textContent = breed.origin;
        document.getElementById('modalCoat').textContent = breed.coat;
        document.getElementById('modalLife').textContent = breed.lifespan;
        document.getElementById('modalHeight').textContent = breed.height;
        document.getElementById('modalTemp').textContent = breed.temperament;
        document.getElementById('modalCare').textContent = breed.care;

        modalBackdrop.classList.add('open');
        modalBackdrop.setAttribute('aria-hidden', 'false');
      });
    });

    modalClose.addEventListener('click', closeModal);
    modalBackdrop.addEventListener('click', (e) => {
      if (e.target === modalBackdrop) closeModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeModal();
    });

    modalBookBtn.addEventListener('click', () => {
      if (selectedBreedId && breedSelect) {
        breedSelect.value = selectedBreedId;
      }
      closeModal();
      document.getElementById('concierge').scrollIntoView({ behavior: 'smooth' });
    });
  </script>
</body>
</html>