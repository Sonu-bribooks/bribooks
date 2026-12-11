<p><?= _li('Dear Team') ?></p>
<p><?= _li('A new order is received with order id: ') ?><?= $order_code ?> <?= _li('and order value of ') ?><?= $currency_code ?> <?=$total?>.</p>
<table style="border:1px solid black; margin-top:10px;">
  <tr>
    <th style="border:2px solid black;"><?= _li('Book Name') ?></th>
    <th style="border:2px solid black;"><?= _li('Quantity') ?></th>
    <th style="border:2px solid black;"><?= _li('Event Name') ?></th>
    <th style="border:2px solid black;"><?= _li('League Name') ?></th>
  </tr>
  <?php foreach ($product_info as $value): ?>
  <tr>
    <td style="border: 1px solid black;"><?php echo $value['book_name']?></td>
    <td style="border: 1px solid black;"><?php echo $value['book_quantity']?></td>
    <td style="border: 1px solid black;"><?php echo $value['event_name']?></td>
    <td style="border: 1px solid black;"><?php echo $value['league_name']?></td>
  </tr>
  <?php endforeach; ?>
</table>
<p><?= _li('Kindly get the order confirmed.') ?></p>
<p><?= _li('Warm Regards,') ?><br>
<?= _li('Tech Team') ?> 📚</p>