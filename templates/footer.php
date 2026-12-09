<?php
/**
 * WorkSphere - Template Footer
 * Closing body/html with form-handler.js script
 * Usage: require 'templates/footer.php';
 */

?>
    <script src="js/form-handler.js"></script>
<script>
setInterval(function(){
    fetch('notifications.php?action=list').then(r=>r.json()).then(d=>{
        const unread = (d.notifications||[]).filter(n=>!n.is_read).length;
        const b = document.getElementById('notif-badge');
        if (b) { b.textContent = unread; b.style.display = unread ? 'block' : 'none'; }
    }).catch(()=>{});
}, 15000);
</script>
</html>
