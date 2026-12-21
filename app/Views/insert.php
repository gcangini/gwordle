<!DOCTYPE html>
<html lang="en">

<head>
    <title>gWordle</title>
</head>

<body>
    <?php $errors = session()->getFlashdata('errors'); ?>
    <?php if (! empty($errors)): ?>
        <div class="alert alert-danger">
            <b>ERROR</b>:
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success = session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <b>SUCCESS</b>: <?= esc($success) ?>
        </div>
    <?php endif; ?>
    <form action="" method="POST">
        User:
        <select name="user" id="user">
            <option value="0">...</option>
            <?php foreach (($users ?? []) as $u): ?>
                <option value="<?= $u['id'] ?>"><?= $u['nick'] ?></option>
            <?php endforeach; ?>
        </select>
        <br>
        Game:
        <select name="game" id="game">
            <option value="0">...</option>
            <?php foreach (($games ?? []) as $g): ?>
                <option value="<?= $g['id'] ?>">#<?= $g['id'] ?> (<?= $g['day'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <br>
        Score:
        <select name="score" id="score">
            <option value="0">...</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="">X</option>
        </select>
        <br>
        <button type="submit">submit</button>
    </form>
</body>

</html>