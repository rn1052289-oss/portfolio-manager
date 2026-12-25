const actionMenus = document.querySelectorAll(
    '[data-project-action-menu]'
);

if (actionMenus.length > 0) {
    const VIEWPORT_MARGIN = 8;
    const MENU_GAP = 6;

    const closeMenu = (menu, focusTrigger = false) => {
        const trigger = menu.querySelector(
            '[data-project-action-trigger]'
        );

        const content = menu.querySelector(
            '[data-project-action-content]'
        );

        if (!trigger || !content) {
            return;
        }

        content.hidden = true;
        content.classList.remove('is-positioned');

        content.style.removeProperty('--project-menu-top');
        content.style.removeProperty('--project-menu-left');

        trigger.setAttribute('aria-expanded', 'false');

        if (focusTrigger) {
            trigger.focus();
        }
    };

    const closeOtherMenus = (currentMenu = null) => {
        actionMenus.forEach((menu) => {
            if (menu === currentMenu) {
                return;
            }

            closeMenu(menu);
        });
    };

    const positionMenu = (menu) => {
        const trigger = menu.querySelector(
            '[data-project-action-trigger]'
        );

        const content = menu.querySelector(
            '[data-project-action-content]'
        );

        if (!trigger || !content || content.hidden) {
            return;
        }

        const triggerRect = trigger.getBoundingClientRect();
        const contentRect = content.getBoundingClientRect();

        let top = triggerRect.bottom + MENU_GAP;
        let left = triggerRect.right - contentRect.width;

        if (
            left + contentRect.width
            > window.innerWidth - VIEWPORT_MARGIN
        ) {
            left =
                window.innerWidth
                - contentRect.width
                - VIEWPORT_MARGIN;
        }

        if (left < VIEWPORT_MARGIN) {
            left = VIEWPORT_MARGIN;
        }

        if (
            top + contentRect.height
            > window.innerHeight - VIEWPORT_MARGIN
        ) {
            top =
                triggerRect.top
                - contentRect.height
                - MENU_GAP;
        }

        if (top < VIEWPORT_MARGIN) {
            top = VIEWPORT_MARGIN;
        }

        content.style.setProperty(
            '--project-menu-top',
            `${Math.round(top)}px`
        );

        content.style.setProperty(
            '--project-menu-left',
            `${Math.round(left)}px`
        );
    };

    const openMenu = (menu) => {
        const trigger = menu.querySelector(
            '[data-project-action-trigger]'
        );

        const content = menu.querySelector(
            '[data-project-action-content]'
        );

        if (!trigger || !content) {
            return;
        }

        closeOtherMenus(menu);

        content.hidden = false;

        /*
         * 一度サイズを取得してからfixed配置へ切り替えることで、
         * tableのoverflowにメニューが切られないようにします。
         */
        content.getBoundingClientRect();

        content.classList.add('is-positioned');

        trigger.setAttribute('aria-expanded', 'true');

        positionMenu(menu);
    };

    actionMenus.forEach((menu) => {
        const trigger = menu.querySelector(
            '[data-project-action-trigger]'
        );

        if (!trigger) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();

            const isOpen =
                trigger.getAttribute('aria-expanded') === 'true';

            if (isOpen) {
                closeMenu(menu);

                return;
            }

            openMenu(menu);
        });
    });

    document.addEventListener('click', (event) => {
        const clickedInsideMenu = event.target.closest(
            '[data-project-action-menu]'
        );

        if (clickedInsideMenu) {
            return;
        }

        closeOtherMenus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        actionMenus.forEach((menu) => {
            const trigger = menu.querySelector(
                '[data-project-action-trigger]'
            );

            if (
                trigger?.getAttribute('aria-expanded')
                !== 'true'
            ) {
                return;
            }

            closeMenu(menu, true);
        });
    });

    window.addEventListener('resize', () => {
        actionMenus.forEach((menu) => {
            const trigger = menu.querySelector(
                '[data-project-action-trigger]'
            );

            if (
                trigger?.getAttribute('aria-expanded')
                !== 'true'
            ) {
                return;
            }

            positionMenu(menu);
        });
    });

    document.addEventListener(
        'scroll',
        () => {
            actionMenus.forEach((menu) => {
                const trigger = menu.querySelector(
                    '[data-project-action-trigger]'
                );

                if (
                    trigger?.getAttribute('aria-expanded')
                    !== 'true'
                ) {
                    return;
                }

                positionMenu(menu);
            });
        },
        true
    );
}