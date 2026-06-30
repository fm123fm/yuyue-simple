// 管理后台 JS
document.addEventListener('DOMContentLoaded', function() {
    // 确认删除
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            var msg = this.getAttribute('data-confirm') || '确定要执行此操作吗？';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // 自动隐藏提示
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 500);
        }, 3000);
    });
});