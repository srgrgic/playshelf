<h2>Users</h2>

<form method="post" action="/admin/users/save" id="users-form">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <?php $isSelf = (int) $u['id'] === (int) currentUser()['id']; ?>
          <tr>
            <td>
              <?= e($u['name']) ?>
              <?php if ($isSelf): ?><span class="meta">(you)</span><?php endif; ?>
            </td>
            <td><?= e($u['email']) ?></td>
            <td>
              <select name="roles[<?= (int) $u['id'] ?>]" <?= $isSelf ? 'disabled' : '' ?>>
                <?php foreach (['user', 'editor', 'admin'] as $role): ?>
                  <option value="<?= $role ?>" <?= $u['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <label class="active-toggle">
                <input type="checkbox" name="active[<?= (int) $u['id'] ?>]" value="1"
                       <?= $u['active'] ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                <span><?= $u['active'] ? 'Active' : 'Inactive' ?></span>
              </label>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="form-footer">
    <button type="submit" class="button">Save changes</button>
  </div>
</form>