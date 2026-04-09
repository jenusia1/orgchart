export const cardTypeConfig = {
    company: {
        type: 'company',
        endpoint: '/organization/field',
        actions: {
            color: { field: 'color' },
            manager: { field: 'manager_id' },
            director: { endpoint: '/organization/director' }
        }
    },
    group: {
        type: 'group',
        endpoint: '/departments/{id}/field',
        orderEndpoint: '/departments/order',
        orderField: 'order',
        actions: {
            color: { field: 'color' },
            manager: { field: 'manager_id' },
            vacancy: { endpoint: '/vacancies' },
            parent: { field: 'parent_id' },
            remove: { endpoint: '/departments/{id}' }
        }
    },
    user: {
        type: 'user',
        endpoint: '/employees/{id}/field',
        orderEndpoint: '/employees/order',
        orderField: 'order',
        actions: {
            color: { field: 'color' }
        }
    },
    vacancy: {
        type: 'vacancy',
        endpoint: '/vacancies/{id}/field',
        orderEndpoint: '/vacancies/order',
        orderField: 'order',
        actions: {
            color: { field: 'color' },
            remove: { endpoint: '/vacancies/{id}' }
        }
    }
};

export const getCardTypeConfig = (type) => cardTypeConfig[type];
export const hasAction = (type, action) => !!cardTypeConfig[type]?.actions[action];
export const getActionConfig = (type, action) => cardTypeConfig[type]?.actions[action];
