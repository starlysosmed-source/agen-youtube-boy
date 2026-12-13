<?php $act = url('/admin/' . $key); ?>
<form method="post" action="<?= e($act) ?>" class="card form panel"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <h2><?= $edit ? 'Sunting' : 'Tambah' ?> <?= e(mb_strtolower($c['title'])) ?></h2>
  <?php foreach ($c['fields'] as $f => [$label, $type]): $val = $edit[$f] ?? ''; ?>
    <?php if ($type === 'checkbox'): ?><label class="check"><input type="checkbox" name="<?= $f ?>"<?= $val ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php elseif ($type === 'textarea'): ?><label><?= e($label) ?><textarea name="<?= $f ?>" rows="<?= $f === 'body' ? 14 : 4 ?>"><?= e((string) $val) ?></textarea></label>
    <?php else: ?><label><?= e($label) ?><input type="<?= $type ?>" name="<?= $f ?>" value="<?= e((string) $val) ?>"></label><?php endif; ?>
  <?php endforeach; ?>
  <p><button class="btn">Simpan</button><?php if ($edit): ?> <a class="btn ghost" href="<?= e($act) ?>">Batal</a><?php endif; ?></p>
</form>
<?php if (!$rows): ?><p class="empty">Belum ada data.</p><?php else: ?>
<div class="table-wrap"><table><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r[$c['label']]) ?><?= isset($r['is_published']) && !$r['is_published'] ? ' <span class="muted small">(draf)</span>' : '' ?></td>
<td style="width:1%;white-space:nowrap"><a class="btn small ghost" href="<?= e($act . '?id=' . $r['id']) ?>">Sunting</a>
  <form method="post" action="<?= e($act) ?>" class="inline" onsubmit="return confirm('Hapus?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn small danger" name="action" value="delete">Hapus</button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
