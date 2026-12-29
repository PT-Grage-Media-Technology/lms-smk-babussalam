<div class="box">
    <div class="box-body">
        <?php 
        $mapel = mysql_fetch_array("SELECT * FROM rb_mata_pelajaran where kode_pelajaran = $_GET[kd]");
        $kelas = mysql_fetch_array("SELECT * FROM rb_kelas where kode_kelas = $_GET[kode_kelas]");

        ?>
        <h2 style="font-size:18px; margin-top:4px; margin-bottom:12px;">Rekap Absen Per Pertemuan Kelas <?= $kelas['nama_kelas'] ?> - <?= $mapel['namamatapelajaran']?> </h2>
        <div class="table-responsive" style="-webkit-overflow-scrolling:touch;">
        <table id="example1" class="table table-bordered table-striped" style="min-width:780px;">
            <thead>
                <tr>
                    <th style='width:20px'>No</th>
                    <th>Hari</th>
                    <th style='width:90px'>Tanggal</th>
                    <th style='width:90px'>Dari Jam Ke</th>
                    <th style='width:70px'>Sampai Jam Ke</th>
                    <th style='width:200px' align=center>Guru</th>
                    <th style='width:220px'>Tujuan Pembelajaran</th>
                    <th style='width:70px'>Pertemuan</th>
                    <th style='width:220px'>Materi</th>
                    <?php if ($_SESSION['level'] != 'kepala') { ?>
                        <th style="width:70px">Action</th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php
                // 🔹 Pastikan session sudah dimulai
                $idGuru = mysql_real_escape_string($_SESSION['id']);
                $tahun = mysql_real_escape_string($_GET['tahun']);

                $sql = "
                SELECT jl.*, g.nama_guru 
                      FROM rb_journal_list jl 
                      LEFT JOIN rb_guru g ON jl.users = g.nip 
                      WHERE jl.kodejdwl='$_GET[id]' 
                     ORDER BY STR_TO_DATE(jl.tanggal, '%Y-%m-%d') ASC
            ";
                $tampil = mysql_query($sql);

                if (!$tampil) {
                    die('Query Error : ' . mysql_error());
                }

                $no = 1;
                if (mysql_num_rows($tampil) == 0) {
                    // Cek jika tidak ada data
                    echo "<tr><td colspan='9' style='text-align:center;'>Tidak ada data</td></tr>";
                } else {

                    $Pertemuan = 1; // Mulai hitung pertemuan dari 1
                    $no = 1;

                    while ($r = mysql_fetch_array($tampil)) {

                        // Hanya proses data utama (parent)
                        if ($r['id_parent_journal'] == NULL || $r['id_parent_journal'] == '') {
                            echo "<tr>
            <td>{$no}</td>
            <td>{$r['hari']}</td>
            <td>" . tgl_indo($r['tanggal']) . "</td>
            <td align='center'>{$r['jam_ke']}</td>
            <td align='center'>{$r['sampai_jam_ke']}</td>
            <td align='center'>" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['nama_guru']) . "</td>
            <td>{$r['tujuan_pembelajaran']}</td>
            <td>{$Pertemuan}</td>
            <td>{$r['materi']}</td>";

                            if ($_SESSION['level'] != 'kepala') {
                                $absenLink = "index.php?view=absensiswa&act=tampilabsen_pertemuan&id={$_GET['kode_kelas']}&kd={$_GET['kd']}&idjr={$_GET['id']}&tgl={$r['tanggal']}&jam={$r['jam_ke']}&id_journal={$r['id_journal']}&tahun={$_GET['tahun']}";
                                echo "<td style='width:200px'><center>
                <a class='btn btn-success btn-xs' title='Absen' href='$absenLink'>
                    <span class='glyphicon glyphicon-edit'>Lihat Absen Pada pertemuan ini</span>
                </a>
            </center></td>";
                            }
                            echo "</tr>";

                            // Increment pertemuan setelah data utama
                            $Pertemuan++;

                            // === Cari sub-data ===
                            $tampilSub = mysql_query("SELECT jl.*, g.nama_guru 
                                  FROM rb_journal_list jl 
                                  LEFT JOIN rb_guru g ON jl.users = g.nip 
                                  WHERE id_parent_journal = '{$r['id_journal']}'");
                            while ($sub = mysql_fetch_array($tampilSub)) {
                                echo "<tr style='background-color:#f9f9f9;'>
                <td></td>
                <td>{$sub['hari']}</td>
                <td>" . tgl_indo($sub['tanggal']) . "</td>
                <td align='center'>{$sub['jam_ke']}</td>
                <td align='center'>{$sub['sampai_jam_ke']}</td>
                <td align='center'>" . (!empty($sub['pengganti']) ? $sub['pengganti'] : $sub['nama_guru']) . "</td>
                <td>{$sub['tujuan_pembelajaran']}</td>
                <td>{$Pertemuan}</td>
                <td>{$sub['materi']}</td>";

                                if ($_SESSION['level'] != 'kepala') {
                                    echo "<td style='width:200px'><center>
                    <a class='btn btn-success btn-xs' title='Lihat Absensi' 
                        href='index.php?view=absensiswa&act=tampilabsen&id={$_GET['kode_kelas']}&kd={$_GET['kd']}&idjr={$_GET['id']}&tgl={$sub['tanggal']}&jam={$sub['jam_ke']}&id_journal={$sub['id_journal']}&tahun={$_GET['tahun']}'>
                        <span class='glyphicon glyphicon-edit'>Absen</span>
                    </a>
                </center></td>";
                                }
                                echo "</tr>";

                                // Increment pertemuan setelah setiap sub-data
                                $Pertemuan++;
                            }

                            // Nomor hanya untuk data utama
                            $no++;
                        }
                    }
                }


                // 🔹 Hapus data bila ada GET hapus
                if (isset($_GET['hapus'])) {
                    $hapusId = mysql_real_escape_string($_GET['hapus']);
                    mysql_query("DELETE FROM hari_libur_nasional WHERE id='$hapusId'");
                    echo "<script>document.location='index.php?view=hari_libur_nasional';</script>";
                }
                ?>
            </tbody>
        </table>
        </div>
    </div>
</div>