<?php
$pageTitle = 'Penerapan Nilai Pancasila';
require_once __DIR__ . '/includes/header.php';
// [sila, teks]
$konteks = [
 'sekolah' => ['Sekolah', 'fa-school', '#4E7A5D', 'Kelas adalah tempat pertama banyak orang berlatih hidup bersama.', [
    [1, 'Memberi waktu dan tempat tenang bagi teman yang beribadah.'],
    [2, 'Tidak merundung, termasuk lewat candaan yang menyakiti.'],
    [3, 'Berkelompok dengan teman dari latar belakang berbeda.'],
    [4, 'Memilih pengurus kelas lewat musyawarah dan pemungutan suara yang jujur.'],
    [5, 'Mengerjakan bagian tugas kelompok sendiri dan tidak menyontek.']]],
 'keluarga' => ['Keluarga', 'fa-house', '#B66C50', 'Nilai paling awal kita pelajari di rumah.', [
    [1, 'Beribadah bersama atau saling menghormati cara ibadah anggota keluarga.'],
    [2, 'Berbicara dengan santun kepada orang tua, adik, dan kakak.'],
    [3, 'Makan bersama dan saling menceritakan hari masing-masing.'],
    [4, 'Membahas keputusan keluarga, misalnya rencana liburan, dengan mendengarkan semua.'],
    [5, 'Membagi pekerjaan rumah secara adil sesuai kemampuan.']]],
 'kampus' => ['Kampus', 'fa-building-columns', '#777D60', 'Di kampus, kebebasan berpendapat bertemu tanggung jawab akademik.', [
    [1, 'Menghormati keragaman keyakinan di organisasi mahasiswa.'],
    [2, 'Menjunjung kejujuran akademik dan menghindari plagiarisme.'],
    [3, 'Mengikuti kegiatan lintas jurusan dan lintas daerah.'],
    [4, 'Berdiskusi dengan argumen, bukan dengan menjatuhkan orang.'],
    [5, 'Membuka akses informasi beasiswa dan kegiatan untuk semua teman.']]],
 'masyarakat' => ['Masyarakat', 'fa-people-roof', '#D08C52', 'Lingkungan tempat tinggal adalah tempat gotong royong paling nyata.', [
    [1, 'Menjaga ketenangan lingkungan saat tetangga merayakan hari besar agamanya.'],
    [2, 'Menjenguk tetangga yang sakit dan membantu yang tertimpa musibah.'],
    [3, 'Ikut kerja bakti dan ronda sesuai kemampuan.'],
    [4, 'Hadir di rapat warga dan menyampaikan pendapat dengan sopan.'],
    [5, 'Ikut iuran sosial dan membeli dari pedagang kecil di sekitar.']]],
 'digital' => ['Dunia digital', 'fa-mobile-screen', '#C49A53', 'Media sosial memperbesar dampak kata-kata kita, baik yang baik maupun yang buruk.', [
    [1, 'Tidak mengolok-olok keyakinan orang lain di kolom komentar.'],
    [2, 'Menahan diri dari perundungan dan tidak menyebarkan data pribadi orang.'],
    [3, 'Tidak membagikan kabar yang belum jelas dan berpotensi memecah belah.'],
    [4, 'Menanggapi perbedaan pendapat dengan argumen dan bahasa sopan.'],
    [5, 'Mendukung kampanye galang dana yang terverifikasi.']]],
];
?>
<section class="page-hero"><div class="container">
  <p class="crumbs">Beranda / Penerapan Nilai</p>
  <h1>Contoh Pancasila di tempat kamu sehari-hari</h1>
  <p class="lead">Tiap contoh diberi label sila yang paling dekat. Satu tindakan bisa menyentuh lebih dari satu sila.</p>
</div></section>

<section class="section" style="padding-top:1.5rem"><div class="container">
  <div class="tabs" data-tabs data-hash>
    <div class="tab-list" role="tablist" aria-label="Pilih lingkungan" aria-orientation="vertical">
      <?php foreach ($konteks as $id => [$nama, $ico, $warna]): ?>
        <button class="tab-btn" role="tab" id="tab-<?= $id ?>" aria-controls="<?= $id ?>" aria-selected="false" tabindex="-1" style="--c:<?= $warna ?>;--on:<?= e(on_color($warna)) ?>">
          <span class="n"><i class="fa-solid <?= $ico ?>" aria-hidden="true" style="font-size:.9rem"></i></span><span><?= e($nama) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
    <div>
      <?php foreach ($konteks as $id => [$nama, $ico, $warna, $intro, $items]): ?>
        <article class="tab-panel" role="tabpanel" id="<?= $id ?>" aria-labelledby="tab-<?= $id ?>" style="--c:<?= $warna ?>;--on:<?= e(on_color($warna)) ?>">
          <div class="panel-card">
            <div class="panel-top"><span class="big-ico"><i class="fa-solid <?= $ico ?>" aria-hidden="true"></i></span>
              <div><h2><?= e($nama) ?></h2><small><?= e($intro) ?></small></div></div>
            <div class="panel-body">
              <ul class="check">
                <?php foreach ($items as [$s, $t]): ?><li><span><?= e($t) ?> <span class="tag s<?= $s ?>">Sila <?= $s ?></span></span></li><?php endforeach; ?>
              </ul>
              <?php if (ready('tantangan.php')): ?><p style="margin:0"><a class="btn btn-primary btn-sm" href="<?= url('tantangan.php') ?>">Coba tantangan kebaikan</a></p><?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
