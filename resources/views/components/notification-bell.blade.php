<div id="notification-bell" style="position: relative; display: inline-block;">
    <button onclick="toggleNotifications()"
        style="position: relative; background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 999px; padding: 8px 12px; cursor: pointer; font-size: 18px;">
        🔔
        <span id="unread-badge"
            style="display: none; position: absolute; top: -4px; right: -4px; background: #dc2626; color: white; border-radius: 999px; padding: 2px 6px; font-size: 11px; font-weight: 700;">
        </span>
    </button>

    <div id="notification-dropdown"
        style="display: none; position: absolute; right: 0; top: 45px; width: 380px; max-height: 500px; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); z-index: 1000; overflow: hidden;">

        <div
            style="padding: 16px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 800;">Thông báo</h3>
            <button onclick="markAllAsRead()"
                style="background: none; border: none; color: #2563eb; font-size: 13px; font-weight: 600; cursor: pointer;">
                Đánh dấu đã đọc
            </button>
        </div>

        <div id="notification-list" style="max-height: 400px; overflow-y: auto;">
            <div style="padding: 40px 20px; text-align: center; color: #9ca3af;">
                Đang tải...
            </div>
        </div>
    </div>
</div>

<script>
    let notificationsOpen = false;

    function toggleNotifications() {
        const dropdown = document.getElementById('notification-dropdown');
        notificationsOpen = !notificationsOpen;

        if (notificationsOpen) {
            dropdown.style.display = 'block';
            loadNotifications();
        } else {
            dropdown.style.display = 'none';
        }
    }

    function loadNotifications() {
        fetch('{{ route("notifications.index") }}')
            .then(res => res.json())
            .then(data => {
                const list = document.getElementById('notification-list');
                const badge = document.getElementById('unread-badge');

                // Update badge
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'block';
                } else {
                    badge.style.display = 'none';
                }

                // Render notifications
                if (data.notifications.length === 0) {
                    list.innerHTML = '<div style="padding: 40px 20px; text-align: center; color: #9ca3af;">Không có thông báo</div>';
                    return;
                }

                list.innerHTML = data.notifications.map(notif => {
                    const isUnread = !notif.read_at;
                    const notifData = notif.data;
                    const isDanger = notifData.is_danger || notifData.type === 'assessment_returned';

                    // Background colors
                    const bgUnread = isDanger ? '#fef2f2' : '#f0fdf4'; // Light red or Light green
                    const bgRead = 'white';
                    const bgHover = '#f9fafb';

                    const currentBg = isUnread ? bgUnread : bgRead;
                    const icon = isDanger ? '⚠️' : '🎓';

                    return `
                    <div onclick="handleNotificationClick('${notif.id}', '${notifData.action_url || notifData.url || '#'}')" 
                         style="padding: 14px 16px; border-bottom: 1px solid #f3f4f6; cursor: pointer; background: ${currentBg}; transition: background 0.2s;"
                         onmouseover="this.style.background='${bgHover}'" 
                         onmouseout="this.style.background='${currentBg}'">
                        <div style="display: flex; gap: 12px; align-items: start;">
                            <div style="font-size: 24px;">${icon}</div>
                            <div style="flex: 1;">
                                <div style="font-weight: ${isUnread ? '700' : '600'}; color: ${isDanger ? '#b91c1c' : '#111827'}; margin-bottom: 4px;">
                                    ${notifData.message || 'Thông báo mới'}
                                </div>
                                <div style="font-size: 12px; color: #6b7280;">
                                    ${notifData.period_name || ''} • ${notifData.created_at || ''}
                                </div>
                            </div>
                            ${isUnread ? `<div style="width: 8px; height: 8px; background: ${isDanger ? '#ef4444' : '#22c55e'}; border-radius: 999px;"></div>` : ''}
                        </div>
                    </div>
                `;
                }).join('');
            })
            .catch(err => {
                console.error('Error loading notifications:', err);
            });
    }

    function handleNotificationClick(notifId, url) {
        // Mark as read
        fetch(`/notifications/${notifId}/read`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => {
            // Redirect to URL
            if (url && url !== '#') {
                window.location.href = url;
            }
        });
    }

    function markAllAsRead() {
        fetch('{{ route("notifications.mark-all-read") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        }).then(() => {
            loadNotifications();
        });
    }

    // Auto-load on page load
    document.addEventListener('DOMContentLoaded', function () {
        fetch('{{ route("notifications.index") }}')
            .then(res => res.json())
            .then(data => {
                const badge = document.getElementById('unread-badge');
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'block';
                }
            });
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function (event) {
        const bell = document.getElementById('notification-bell');
        if (!bell.contains(event.target) && notificationsOpen) {
            toggleNotifications();
        }
    });
</script>