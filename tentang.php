<?php
$pageTitle = 'Tentang Pancasila';
require_once __DIR__ . '/includes/header.php';
$tl = [
  ['29 Mei - 1 Juni 1945', 'Sidang pertama BPUPKI membahas dasar negara. Beberapa tokoh menyampaikan gagasan masing-masing.'],
  ['1 Juni 1945', 'Ir. Soekarno menyampaikan pidato tentang lima dasar negara. Tanggal ini ditetapkan sebagai Hari Lahir Pancasila.'],
  ['22 Juni 1945', 'Panitia Sembilan menyepakati rumusan yang dikenal sebagai Piagam Jakarta.'],
  ['17 Agustus 1945', 'Indonesia memproklamasikan kemerdekaan.'],
  ['18 Agustus 1945', 'PPKI mengesahkan UUD 1945 dengan Pembukaan yang memuat rumusan Pancasila seperti yang kita kenal sekarang.'],
];
$kedudukan = [
  ['Dasar negara', 'Menjadi landasan bagi penyelenggaraan negara dan pembentukan aturan.', 'var(--sila3)'],
  ['Pandangan hidup', 'Menjadi pedoman sikap dan perilaku bangsa dalam kehidupan sehari-hari.', 'var(--sila5)'],
  ['Ideologi nasional', 'Menyatukan cita-cita bersama bangsa yang beragam.', 'var(--sila2)'],
  ['Sumber hukum', 'Disebut sebagai sumber dari segala sumber hukum negara dalam peraturan perundang-undangan.', 'var(--sila1)'],
];
$faq = [
  ['Apa arti kata Pancasila?', 'Berasal dari bahasa Sanskerta: panca berarti lima dan sila berarti prinsip atau asas. Jadi Pancasila adalah lima prinsip dasar.'],
  ['Mengapa sila harus dibaca sebagai satu kesatuan?', 'Kelima sila saling menjiwai. Sila pertama menjiwai yang lain, dan keempat sila lainnya menjelaskan bagaimana nilai itu hidup dalam hubungan antarmanusia.'],
  ['Apa arti 17, 8, 19, dan 45 pada burung Garuda?', 'Jumlah bulu pada sayap (17), ekor (8), pangkal ekor (19), dan leher (45) menunjuk pada tanggal proklamasi: 17-8-1945.'],
  ['Dari mana semboyan Bhinneka Tunggal Ika?', 'Dari kitab Sutasoma karya Mpu Tantular. Artinya berbeda-beda tetapi tetap satu.'],
];
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Tentang Pancasila</p>
  <h1>Dari perdebatan para pendiri bangsa menjadi dasar kita bersama</h1>
  <p class="lead">Pancasila lahir dari musyawarah panjang. Memahami asal-usulnya membantu kita melihat mengapa nilai-nilainya masih relevan.</p>
</div></section>

<section class="section" style="padding-top:2rem"><div class="container grid grid-2" style="align-items:start;gap:3rem">
  <div class="reveal">
    <h2>Sejarah singkat</h2>
    <ol class="timeline">
      <?php foreach ($tl as [$tgl, $isi]): ?><li><b><?= e($tgl) ?></b><?= e($isi) ?></li><?php endforeach; ?>
    </ol>
  </div>
  <div class="reveal" data-d="100">
    <h2>Pengertian dan makna</h2>
    <p>Pancasila adalah dasar negara dan pedoman hidup bangsa Indonesia yang terdiri atas lima sila: ketuhanan, kemanusiaan, persatuan, kerakyatan, dan keadilan sosial.</p>
    <p>Secara filosofis, Pancasila memandang manusia sebagai makhluk yang berhubungan dengan Tuhan, sesama, bangsa, dan masyarakat. Karena itu nilai-nilainya mengatur hubungan kita dengan keempatnya sekaligus, bukan salah satunya saja.</p>
    <p>Soekarno menyebut gotong royong sebagai perasan dari kelima sila. Di situlah nilai yang paling mudah kita praktikkan sehari-hari.</p>
  </div>
</div></section>

<section class="section sec-forest"><div class="container">
  <div class="section-head reveal"><h2>Kedudukan Pancasila</h2></div>
  <div class="grid grid-2">
    <?php foreach ($kedudukan as $i => [$j, $d, $c]): ?>
      <div class="fact reveal" data-d="<?= $i * 70 ?>" style="--c:<?= $c ?>"><h3><?= e($j) ?></h3><p><?= e($d) ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section"><div class="container" style="max-width:820px">
  <div class="section-head reveal"><h2>Pertanyaan yang sering muncul</h2></div>
  <?php foreach ($faq as [$q, $a]): ?>
    <details class="faq reveal"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
  <?php endforeach; ?>
  <p class="reveal" style="margin-top:2rem"><a class="btn btn-primary" href="<?= url('sila.php') ?>">Lanjut ke lima sila</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
