<?php 
if ($_GET['act'] == '') { 
?>
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">
                    Jadwal Pembina Ekstrakurikuler Anda
                </h3>
            </div><!-- /.box-header -->

            <div class="box-body">
                <div class="table-responsive">
                    <table id="example1" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style='width:40px'>No</th>
                                <th>Ekstrakurikuler</th>
                                <th>Hari</th>
                                <th>Jam</th>
                                <th>Tempat</th>
                                <th style='width:100px'>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tampil = mysql_query("SELECT a.*, b.nama_ekstrakulikuler, c.nama_guru FROM rb_jadwal_ekstrakulikuler a 
                                                  LEFT JOIN rb_ekstrakulikuler b ON a.id_ekstrakulikuler=b.id_ekstrakulikuler
                                                  LEFT JOIN rb_guru c ON a.nip_pembina=c.nip 
                                                  WHERE a.nip_pembina='$_SESSION[id]'
                                                  ORDER BY a.id_jadwal_ekstrakulikuler DESC");
                            $no = 1;
                            while ($r = mysql_fetch_array($tampil)) {
                                $jam_m = substr($r['jam_mulai'], 0, 5);
                                $jam_s = substr($r['jam_selesai'], 0, 5);
                                echo "<tr>
                                        <td>$no</td>
                                        <td>$r[nama_ekstrakulikuler]</td>
                                        <td>$r[hari]</td>
                                        <td>$jam_m - $jam_s WIB</td>
                                        <td>$r[tempat]</td>
                                        <td>
                                            <a class='btn btn-success btn-xs' href='index.php?view=agenda_ekskul&id=$r[id_jadwal_ekstrakulikuler]'>
                                                Detail
                                            </a>
                                        </td>
                                      </tr>";
                                $no++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div><!-- /.box-body -->
        </div><!-- /.box -->
    </div>

    <style>
        .table-responsive {
            overflow-x: auto;
        }
        @media (min-width: 768px) {
            .table-responsive {
                overflow-x: visible;
            }
        }
    </style>
<?php
}
?>
