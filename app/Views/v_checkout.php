<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="row">
    <div class="col-lg-6">
        <?= form_open('buy', 'class="row g-3"') ?>

<?= form_hidden('username', session()->get('username')) ?>

<?= form_input([
    'type' => 'hidden', 
    'name' => 'total_harga', 
    'id' => 'total_harga']) ?>

<div class="col-12">
    <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'     => 'nama',
        'id'       => 'nama',
        'class'    => 'form-control',
        'value'    => session()->get('username'),
        'readonly' => true]) ?>
</div>
<div class="col-12">
    <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'  => 'alamat',
        'id'    => 'alamat',
        'class' => 'form-control']) ?>
</div> 
<div class="col-12"> 
    <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
    <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
</div>
<div class="col-12"> 
    <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?> 
   <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
</div>
<div class="col-12">
    <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
    <?= form_input([
        'name'  => 'kupon_code',
        'id'    => 'kupon_code',
        'class' => 'form-control',
        'placeholder' => 'Contoh: HEMAT / SUPER']) ?>
    <small class="text-muted">Tersedia: HEMAT (15%), SUPER (20%)</small>
</div>
<div class="col-12">
    <?= form_submit(
        'submit',
        'Buat Pesanan',
        ['class' => 'btn btn-primary']) ?>
</div>

<?= form_close() ?> 
    </div>
    <div class="col-lg-6">
        <table class="table">
  <thead>
      <tr>
          <th scope="col">Nama</th>
          <th scope="col">Harga</th>
          <th scope="col">Jumlah</th>
          <th scope="col">Sub Total</th>
      </tr>
  </thead>
  <tbody>
      <?php 
      if (!empty($items)) :
          foreach ($items as $index => $item) :
      ?>
              <tr>
                  <td><?= $item['name'] ?></td>
                  <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                  <td><?= $item['qty'] ?></td>
                  <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
              </tr>
      <?php
          endforeach;
      endif;
      ?>
      <tr>
    <td colspan="2"></td>
    <td>Subtotal</td>
    <td><?= number_to_currency($total, 'IDR') ?></td>
</tr>
<tr>
    <td colspan="2"></td>
    <td>Diskon Kupon</td>
    <td><span id="ket_diskon_kupon">-IDR 0</span></td>
</tr>
<tr>
    <td colspan="2"></td>
    <td>Biaya Admin</td>
    <td><span id="ket_biaya_admin">IDR 0</span></td>
</tr>
<tr>
    <td colspan="2"></td>
    <td>Cashback</td>
    <td><span id="ket_cashback">IDR 0</span></td>
</tr>
<tr>
    <td colspan="2"></td>
    <td>Subtotal (+Admin-Kupon)</td>
    <td><span id="ket_subtotal_adjust"><?= number_to_currency($total, 'IDR') ?></span></td>
</tr>
<tr>
            <td colspan="2"></td>
            <td>Grand Total (incl. Ongkir)</td>
            <td><span id="total"><?= number_to_currency($total, 'IDR') ?></span></td>
          </tr>
             </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    let subtotal = <?= $total ?>;
    hitungTotal();

    function hitungBiayaAdmin(total) {
        return total <= 20000000 ? total * 0.005 : total * 0.0075;
    }

    function hitungDiskonKupon(total, kode) {
        kode = (kode || '').trim().toUpperCase();
        const daftar = { 'HEMAT': 0.15, 'SUPER': 0.20 };
        return daftar[kode] ? total * daftar[kode] : 0;
    }

    function hitungCashback(total) {
        return total > 10000000 ? total * 0.02 : 0;
    }

    function formatRupiah(angka) {
        return `IDR ${Math.round(angka).toLocaleString('id-ID')}`;
    }

    function hitungTotal() {
        const kuponCode = $('#kupon_code').val();

        const biayaAdmin  = hitungBiayaAdmin(subtotal);
        const diskonKupon = hitungDiskonKupon(subtotal, kuponCode);
        const cashback    = hitungCashback(subtotal);

        const subtotalAdjust = subtotal - diskonKupon + biayaAdmin;
        const grandTotal = subtotalAdjust + ongkir;

        $('#ket_biaya_admin').text(formatRupiah(biayaAdmin));
        $('#ket_diskon_kupon').text('-' + formatRupiah(diskonKupon));
        $('#ket_cashback').text(formatRupiah(cashback));
        $('#ket_subtotal_adjust').text(formatRupiah(subtotalAdjust));

        $("#ongkir").val(ongkir);
        $("#total").text(formatRupiah(grandTotal));
        $("#total_harga").val(grandTotal);
    }

    $('#kupon_code').on('input', hitungTotal);

    $('#kelurahan').select2({
        placeholder: 'Cari daerah tujuan',
        minimumInputLength: 3, 
        ajax: {
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return { q: params.term };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        }
    });

    $("#kelurahan").on('change', function () {
        let id_kelurahan = $(this).val();

        $("#layanan").empty();
        ongkir = 0;
        hitungTotal(); 

        $.ajax({
            url: "<?= site_url('ajax/costs') ?>", 
            dataType: "json",
            data: { destination: id_kelurahan },
            success: function (data) { 
                data.forEach(function (item) {
                    $("#layanan").append(
                        $('<option>', {
                            value: item.cost,
                            text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                        })
                    );
                });
            }
        });
    });

    $("#layanan").on('change', function() {
        ongkir = parseInt($(this).val());
        hitungTotal();
    }); 
});
</script>
<?= $this->endSection() ?>

