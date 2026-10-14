(() => {
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const cookie = document.cookie.split('; ').find((value) => value.startsWith('browser_timezone='));
    const stored = cookie ? decodeURIComponent(cookie.slice('browser_timezone='.length)) : '';
    if (stored !== timezone) {
        document.cookie = `browser_timezone=${encodeURIComponent(timezone)}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
        if (document.cookie.includes(`browser_timezone=${encodeURIComponent(timezone)}`)) {
            location.reload();
            return;
        }
    }
    const options = {
        date: { day: '2-digit', month: 'short', year: 'numeric' },
        time: { hour: '2-digit', minute: '2-digit', timeZoneName: 'short' },
        datetime: { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZoneName: 'short' },
        long: { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' },
    };
    document.querySelectorAll('[data-local-time]').forEach((element) => {
        if (element.dateTime) element.textContent = new Intl.DateTimeFormat('id-ID', options[element.dataset.localTime]).format(new Date(element.dateTime));
    });
    document.querySelectorAll('[data-browser-timezone]').forEach((element) => { element.value = timezone; });
    document.querySelectorAll('[data-timezone-label]').forEach((element) => { element.textContent = timezone; });
    const localNow = () => {
        const date = new Date();
        const pad = (value) => String(value).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    };
    document.querySelectorAll('input[type="datetime-local"]').forEach((element) => {
        const refresh = () => { element.max = localNow(); };
        refresh();
        element.addEventListener('focus', refresh);
        element.form?.addEventListener('submit', refresh);
    });
})();
