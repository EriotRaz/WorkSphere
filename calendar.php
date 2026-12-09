<?php
require_once 'config.php';
$requireRole = null;
require 'templates/auth_guard.php';
$db = Database::getInstance();
$month = intval($_GET['m'] ?? date('n'));
$year = intval($_GET['y'] ?? date('Y'));
if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }
$firstDay = mktime(0,0,0,$month,1,$year);
$daysInMonth = date('t', $firstDay);
$startWeekday = date('N', $firstDay); // 1=Mon
$events = [];
$stmt = $db->prepare("SELECT * FROM events WHERE MONTH(event_date)=? AND YEAR(event_date)=?");
$stmt->execute([$month, $year]);
foreach ($stmt->fetchAll() as $e) { $events[(int)date('j', strtotime($e['event_date']))][] = $e; }
$pageTitle = 'Calendrier';
require 'templates/header.php';
?>
<div class="container">
    <h1>Calendrier</h1>
    <div style="display:flex;justify-content:space-between;margin-bottom:16px;">
        <a href="?m=<?= $month-1 ?>&y=<?= $year ?>" class="btn btn-ghost">Mois precedent</a>
        <strong><?= date('F Y', $firstDay) ?></strong>
        <a href="?m=<?= $month+1 ?>&y=<?= $year ?>" class="btn btn-ghost">Mois suivant</a>
    </div>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr><?php foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $d): ?><th style="padding:8px;border:1px solid var(--border);"><?= $d ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
            <?php
            $day = 1;
            for ($w = 0; $w < 6; $w++) {
                echo '<tr>';
                for ($d = 1; $d <= 7; $d++) {
                    if (($w === 0 && $d < $startWeekday) || $day > $daysInMonth) {
                        echo '<td style="border:1px solid var(--border);height:80px;"></td>';
                    } else {
                        echo '<td style="border:1px solid var(--border);height:80px;vertical-align:top;padding:4px;">';
                        echo '<strong>' . $day . '</strong>';
                        if (isset($events[$day])) {
                            foreach ($events[$day] as $e) {
                                echo '<div style="font-size:11px;background:var(--bg);border-radius:4px;padding:2px 4px;margin-top:2px;">' . escape($e['title']) . '</div>';
                            }
                        }
                        echo '</td>';
                        $day++;
                    }
                }
                echo '</tr>';
                if ($day > $daysInMonth) break;
            }
            ?>
        </tbody>
    </table>
</div>
<?php require 'templates/footer.php'; ?>
