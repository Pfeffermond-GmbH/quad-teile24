export default class ZenPasswordTogglePlugin extends window.PluginBaseClass {

    static options = {
        hiddenClass: 'd-none',
        iconClasses: ['icon', 'eye', 'password-toggle-icon'],
        toggleBtnClasses: ['btn', 'btn-link', 'password-toggle'],
        passwordContainerClasses: 'password-toggle-container',
        eyeOpen: '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><defs><path d="M12.001 20C7.7019 20 3.827 17.7042.412 13.21a2 2 0 0 1 0-2.4201C3.827 6.2959 7.7018 4 12.001 4c4.2994 0 8.1741 2.2958 11.5892 6.79a2 2 0 0 1 0 2.4201C20.175 17.7041 16.3004 20 12.001 20zm0-2c3.6119 0 6.9325-1.9675 9.9968-6-3.0643-4.0325-6.3849-6-9.9967-6-3.6118 0-6.9324 1.9675-9.9968 6 3.0644 4.0325 6.385 6 9.9968 6zM12 16c-2.2091 0-4-1.7909-4-4 0-2.2091 1.7909-4 4-4 2.2091 0 4 1.7909 4 4 0 2.2091-1.7909 4-4 4zm0-2c1.1046 0 2-.8954 2-2s-.8954-2-2-2-2 .8954-2 2 .8954 2 2 2z" id="icons-default-eye-open"></path></defs><use xlink:href="#icons-default-eye-open" fill="#758CA3" fill-rule="evenodd"></use></svg>',
        eyeClosed: '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24" height="24" viewBox="0 0 24 24"><defs><path d="M2.9877 16.101c-.8852-.8319-1.7435-1.7957-2.5758-2.891a2 2 0 0 1 0-2.4201C3.8271 6.2958 7.7018 4 12.0011 4c.6958 0 1.3825.0605 2.0593.1815.5436.0972.9056.6167.8084 1.1604-.0972.5436-.6168.9056-1.1604.8084A9.6795 9.6795 0 0 0 12.001 6c-3.6118 0-6.9324 1.9675-9.9968 6 .7668 1.009 1.5512 1.8898 2.3522 2.6428a1.018 1.018 0 0 1 .026.025c.3904.3906.3904 1.0237 0 1.4143-.3842.384-1.003.3904-1.3948.019zM20.293 2.293c.3905-.3905 1.0237-.3905 1.4142 0 .3905.3905.3905 1.0237 0 1.4142l-18 18c-.3905.3905-1.0237.3905-1.4142 0-.3905-.3905-.3905-1.0237 0-1.4142l18-18zm-.6518 7.06c-.4026-.3781-.4224-1.011-.0442-1.4135.378-.4026 1.011-.4224 1.4135-.0443.8866.8329 1.7463 1.798 2.5798 2.8948a2 2 0 0 1 0 2.4202C20.1751 17.7042 16.3004 20 12.0011 20c-.6966 0-1.3839-.0606-2.0613-.1818-.5437-.0973-.9055-.617-.8082-1.1606.0973-.5436.6169-.9055 1.1605-.8082a9.6793 9.6793 0 0 0 1.709.1506c3.6118 0 6.9324-1.9675 9.9967-6-.7682-1.011-1.554-1.8932-2.3567-2.6471z" id="icons-default-eye-crossed"></path></defs><use xlink:href="#icons-default-eye-crossed" fill="#758CA3" fill-rule="evenodd"></use></svg>'
    };

    init() {
        this._initTemplate();
        this._registerEvents();
    }

    _registerEvents() {
        this._toggleBtn.addEventListener('click', this.togglePassword.bind(this));
    }

    togglePassword() {
        const isPasswordVisible = this.el.type === 'text';

        if (isPasswordVisible) {
            this._hidePassword();
        } else {
            this._showPassword();
        }
    }

    _showPassword() {
        const opts = this.options;

        this.el.type = 'text';
        this._eyeOpen.classList.toggle(opts.hiddenClass);
        this._eyeCrossed.classList.toggle(opts.hiddenClass);
        this._toggleBtn.setAttribute('aria-label', `${snippets.passwordHide}`);
    }

    _hidePassword() {
        const opts = this.options;

        this.el.type = 'password';
        this._eyeOpen.classList.toggle(opts.hiddenClass);
        this._eyeCrossed.classList.toggle(opts.hiddenClass);
        this._toggleBtn.setAttribute('aria-label', `${snippets.passwordShow}`);
    }

    /**
     * Initializes the template by wrapping the input, icons, and validation message together,
     * keeping the validation logic intact and ensuring the structure is valid.
     *
     * @private
     * @method _initTemplate
     */
    _initTemplate() {
        const opts = this.options;

        // Create a container for input, icons, and validation message
        const container = document.createElement('div');
        container.classList.add(opts.passwordContainerClasses);

        // Create the span for the icons
        this._toggleBtn = document.createElement('button');
        this._toggleBtn.setAttribute('type', 'button');
        this._toggleBtn.setAttribute('aria-label', `${snippets.passwordShow}`);
        this._toggleBtn.classList.add(...opts.toggleBtnClasses);

        // Create the eye icons
        this._eyeOpen = document.createElement('span');
        this._eyeCrossed = document.createElement('span');

        this._eyeOpen.innerHTML = `${opts.eyeOpen}`;
        this._eyeOpen.classList.add(...opts.iconClasses);

        this._eyeCrossed.innerHTML = `${opts.eyeClosed}`;
        this._eyeCrossed.classList.add(...opts.iconClasses, opts.hiddenClass);

        this._toggleBtn.appendChild(this._eyeOpen);
        this._toggleBtn.appendChild(this._eyeCrossed);

        // Wrap the input and validation message in the container
        const parent = this.el.parentNode;
        parent.insertBefore(container, this.el);
        container.appendChild(this.el);

        // Move the validation message into the container after the input
        const validationMessage = parent.querySelector('.js-validation-message');
        if (validationMessage) {
            container.appendChild(validationMessage);
        }

        container.appendChild(this._toggleBtn);
    }
}
