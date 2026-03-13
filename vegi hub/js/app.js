/**
 * VegiHub - Main Application JavaScript
 * Handles: session management, cart, AJAX helpers, AI chat widget, navbar auth
 */

const VegiHub = {
    // =============================================
    // AJAX Helper
    // =============================================
    async api(url, method = 'GET', data = null) {
        const opts = {
            method,
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin'
        };
        if (data && method !== 'GET') {
            opts.body = JSON.stringify(data);
        }
        try {
            const res = await fetch(url, opts);
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (parseError) {
                console.error('Invalid JSON response:', text);
                return {
                    success: false,
                    message: res.ok ? 'Invalid server response. Please try again.' : `Request failed with status ${res.status}.`
                };
            }
        } catch (e) {
            console.error('API Error:', e);
            return { success: false, message: 'Network error. Please try again.' };
        }
    },

    // Upload a file (profile photo or product image)
    async uploadFile(fileInput, type = 'profile') {
        if (!fileInput || !fileInput.files || !fileInput.files[0]) {
            return { success: false, message: 'No file selected.' };
        }
        const fd = new FormData();
        fd.append('file', fileInput.files[0]);
        fd.append('type', type);
        try {
            const res = await fetch('api/upload.php', {
                method: 'POST',
                credentials: 'same-origin',
                body: fd
            });
            return await res.json();
        } catch (e) {
            console.error('Upload Error:', e);
            return { success: false, message: 'Upload failed. Please try again.' };
        }
    },

    // =============================================
    // Session & Auth
    // =============================================
    currentUser: null,

    async checkSession() {
        const data = await this.api('api/session_check.php');
        this.currentUser = data.logged_in ? data.user : null;
        this.updateNavbar();
        this.updateCartBadge();
        return this.currentUser;
    },

    updateNavbar() {
        const loginBtns = document.querySelectorAll('.nav-login-btn');
        const userMenus = document.querySelectorAll('.nav-user-menu');
        const userNameEls = document.querySelectorAll('.nav-user-name');
        const userAvatarEls = document.querySelectorAll('.nav-user-avatar');

        if (this.currentUser) {
            loginBtns.forEach(el => el.classList.add('d-none'));
            userMenus.forEach(el => el.classList.remove('d-none'));
            userNameEls.forEach(el => {
                el.textContent = this.currentUser.first_name;
            });
            // Set profile photo or fallback to initials avatar
            const avatarUrl = this.currentUser.profile_photo_url 
                ? this.currentUser.profile_photo_url 
                : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(this.currentUser.first_name + ' ' + this.currentUser.last_name) + '&background=10b981&color=fff&size=40&bold=true';
            userAvatarEls.forEach(el => {
                el.src = avatarUrl;
            });
            // Auto-set dashboard link
            const dashLink = document.getElementById('dashboardLink');
            if (dashLink) dashLink.href = this.getDashboardUrl();
        } else {
            loginBtns.forEach(el => el.classList.remove('d-none'));
            userMenus.forEach(el => el.classList.add('d-none'));
        }
    },

    getDashboardUrl() {
        if (!this.currentUser) return 'login.html';
        const roles = { admin: 'admin_dashboard.html', seller: 'seller_dashboard.html', buyer: 'buyer_dashboard.html' };
        return roles[this.currentUser.role] || 'index.html';
    },

    async logout() {
        await this.api('api/logout.php');
        this.currentUser = null;
        // Clear session storage
        sessionStorage.clear();
        // Prevent back-button from showing cached page
        window.location.replace('login.html');
    },

    // =============================================
    // Cart
    // =============================================
    async addToCart(productId, quantity = 1) {
        if (!this.currentUser) {
            this.showToast('Please login to add items to cart.', 'warning');
            setTimeout(() => window.location.href = 'login.html', 1500);
            return;
        }
        const data = await this.api('api/cart.php', 'POST', { product_id: productId, quantity });
        if (data.success) {
            this.showToast(data.message, 'success');
            this.updateCartBadge(data.cart_count);
        } else {
            this.showToast(data.message, 'danger');
        }
        return data;
    },

    async updateCartBadge(count) {
        if (count === undefined) {
            if (this.currentUser) {
                const data = await this.api('api/cart.php');
                count = data.success ? data.count : 0;
            } else {
                count = 0;
            }
        }
        document.querySelectorAll('.cart-badge').forEach(el => {
            el.textContent = count;
            el.style.display = count > 0 ? 'inline-block' : 'none';
        });
    },

    // =============================================
    // Toast Notifications
    // =============================================
    showToast(message, type = 'success') {
        let container = document.getElementById('vh-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'vh-toast-container';
            container.style.cssText = 'position: fixed; top: 90px; right: 20px; left: auto; z-index: 9999; display: flex; flex-direction: column; gap: 10px;';
            document.body.appendChild(container);
        }

        const icons = {
            success: 'fa-circle-check',
            danger: 'fa-circle-exclamation',
            warning: 'fa-triangle-exclamation',
            info: 'fa-circle-info'
        };
        const colors = {
            success: '#10b981',
            danger: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6'
        };

        const toast = document.createElement('div');
        toast.style.cssText = `
            background: white; padding: 14px 20px; border-radius: 12px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 12px;
            min-width: 280px; max-width: 400px; border-left: 4px solid ${colors[type]};
            animation: slideInRight 0.3s ease-out; font-size: 14px;
        `;
        toast.innerHTML = `
            <i class="fa-solid ${icons[type]}" style="color: ${colors[type]}; font-size: 18px;"></i>
            <span style="flex: 1; color: #1e293b; font-weight: 500;">${message}</span>
            <i class="fa-solid fa-xmark" style="cursor: pointer; color: #94a3b8; font-size: 14px;" onclick="this.parentElement.remove()"></i>
        `;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    },

    // =============================================
    // Geolocation
    // =============================================
    userLocation: null,

    getUserLocation() {
        return new Promise((resolve) => {
            if (this.userLocation) {
                resolve(this.userLocation);
                return;
            }
            if (!navigator.geolocation) {
                resolve(null);
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.userLocation = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude
                    };
                    resolve(this.userLocation);
                },
                () => resolve(null),
                { timeout: 10000 }
            );
        });
    },

    // =============================================
    // AI Chat Widget
    // =============================================
    initChatWidget() {
        if (document.getElementById('vh-chat-widget')) return;
        const isMobile = window.matchMedia('(max-width: 576px)').matches;

        const widget = document.createElement('div');
        widget.id = 'vh-chat-widget';
        widget.innerHTML = `
            <div id="vh-chat-btn" onclick="VegiHub.toggleChat()" style="
                position: fixed; bottom: ${isMobile ? '18px' : '24px'}; right: ${isMobile ? '18px' : '24px'}; width: 60px; height: 60px;
                border-radius: 50%; background: linear-gradient(135deg, #10b981, #059669);
                display: flex; align-items: center; justify-content: center;
                cursor: pointer; box-shadow: 0 8px 30px rgba(16,185,129,0.4);
                z-index: 9998; transition: all 0.3s ease;
            ">
                <i class="fa-solid fa-robot" style="color: white; font-size: 24px;"></i>
            </div>
            <div id="vh-chat-panel" style="
                position: fixed; bottom: ${isMobile ? '88px' : '100px'}; right: ${isMobile ? '12px' : '24px'}; width: ${isMobile ? 'calc(100vw - 24px)' : '380px'}; max-width: ${isMobile ? '420px' : '380px'}; max-height: ${isMobile ? '70vh' : '500px'};
                background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.2);
                z-index: 9998; display: none; flex-direction: column; overflow: hidden;
            ">
                <div style="
                    padding: 18px 20px; background: linear-gradient(135deg, #10b981, #059669);
                    color: white; display: flex; align-items: center; justify-content: space-between;
                ">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-robot" style="font-size: 20px;"></i>
                        <div>
                            <div style="font-weight: 700; font-size: 15px;">VegiBot</div>
                            <div style="font-size: 11px; opacity: 0.85;">AI Assistant</div>
                        </div>
                    </div>
                    <i class="fa-solid fa-xmark" style="cursor: pointer; font-size: 18px;" onclick="VegiHub.toggleChat()"></i>
                </div>
                <div id="vh-chat-messages" style="
                    flex: 1; padding: 16px; overflow-y: auto; max-height: 340px;
                    display: flex; flex-direction: column; gap: 12px;
                ">
                    <div class="vh-bot-msg" style="
                        background: #f0fdf4; padding: 12px 16px; border-radius: 16px 16px 16px 4px;
                        font-size: 14px; color: #1e293b; max-width: 85%;
                    ">
                        Hi! 🌿 I'm VegiBot, your veggie assistant. Ask me about vegetables, recipes, or nutrition!
                    </div>
                </div>
                <div style="padding: 12px 16px; border-top: 1px solid #f1f5f9; display: flex; gap: 8px;">
                    <input type="text" id="vh-chat-input" placeholder="Ask about veggies..." style="
                        flex: 1; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 10px 14px;
                        font-size: 14px; outline: none; transition: border-color 0.2s;
                    " onkeypress="if(event.key==='Enter')VegiHub.sendChat()">
                    <button onclick="VegiHub.sendChat()" style="
                        width: 42px; height: 42px; border-radius: 12px; border: none;
                        background: #10b981; color: white; cursor: pointer; display: flex;
                        align-items: center; justify-content: center; transition: all 0.2s;
                    ">
                        <i class="fa-solid fa-paper-plane" style="font-size: 14px;"></i>
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(widget);
    },

    toggleChat() {
        const panel = document.getElementById('vh-chat-panel');
        const btn = document.getElementById('vh-chat-btn');
        if (panel.style.display === 'none' || !panel.style.display) {
            panel.style.display = 'flex';
            btn.style.display = 'none';
            document.getElementById('vh-chat-input').focus();
        } else {
            panel.style.display = 'none';
            btn.style.display = 'flex';
        }
    },

    async sendChat() {
        const input = document.getElementById('vh-chat-input');
        const msg = input.value.trim();
        if (!msg) return;

        const container = document.getElementById('vh-chat-messages');

        // User message
        container.innerHTML += `
            <div style="align-self: flex-end; background: #10b981; color: white; padding: 10px 16px;
                 border-radius: 16px 16px 4px 16px; font-size: 14px; max-width: 85%;">${msg}</div>
        `;
        input.value = '';
        container.scrollTop = container.scrollHeight;

        // Typing indicator
        const typingId = 'typing-' + Date.now();
        container.innerHTML += `
            <div id="${typingId}" style="background: #f0fdf4; padding: 12px 16px; border-radius: 16px 16px 16px 4px;
                 font-size: 14px; color: #94a3b8; max-width: 85%;">
                <i class="fa-solid fa-ellipsis fa-beat"></i> Thinking...
            </div>
        `;
        container.scrollTop = container.scrollHeight;

        const data = await this.api('api/ai_chat.php', 'POST', { message: msg });
        const typing = document.getElementById(typingId);
        if (typing) typing.remove();

        const reply = data.success ? data.reply : (data.message || 'Sorry, something went wrong. Please try again!');
        container.innerHTML += `
            <div style="background: #f0fdf4; padding: 12px 16px; border-radius: 16px 16px 16px 4px;
                 font-size: 14px; color: #1e293b; max-width: 85%;">${reply}</div>
        `;
        container.scrollTop = container.scrollHeight;

        if (data.success && data.is_fallback) {
            this.showToast('AI service is unavailable, showing fallback response.', 'warning');
        }
    },

    // =============================================
    // Utility: Format currency
    // =============================================
    formatPrice(amount) {
        return '₹' + parseFloat(amount).toFixed(2);
    },

    formatDate(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
    },

    timeAgo(dateStr) {
        const now = new Date();
        const date = new Date(dateStr);
        const diff = Math.floor((now - date) / 1000);
        if (diff < 60) return 'just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' mins ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
        return this.formatDate(dateStr);
    },

    // =============================================
    // Init
    // =============================================
    async init() {
        await this.checkSession();
        this.initChatWidget();

        // Inject toast animation CSS
        if (!document.getElementById('vh-anim-css')) {
            const style = document.createElement('style');
            style.id = 'vh-anim-css';
            style.textContent = `
                @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
                @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
            `;
            document.head.appendChild(style);
        }
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => VegiHub.init());
