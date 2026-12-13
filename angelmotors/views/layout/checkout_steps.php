<?php
/** Progress steps: 1 Cart, 2 Details, 3 Confirmation. Variable: $step */
$steps = ['Cart', 'Delivery & details', 'Order placed'];
?>
<ol class="checkout-steps" aria-label="Checkout progress">
  <?php foreach ($steps as $i => $label): $n = $i + 1; ?>
    <li class="<?= $n < $step ? 'is-done' : ($n === $step ? 'is-current' : '') ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
      <span><?= $n < $step ? icon('check') : $n ?></span><?= e($label) ?>
    </li>
  <?php endforeach; ?>
</ol>
