class OrgChart {

	constructor (container, config = {}) {
		this.container = document.getElementById(container);
		if (this.container === null) return this.error('Container is not isset.');

        this.config = {
            mode: 'view',
            schemaId: null,
            cardClass: 'oc-card',
            groupClass: 'oc-card-group',
            groupsClass: 'oc-card-groups',
            ...config
        };

        this.design = this.config.mode === 'edit';

		this.modules = {
			request: new RequestModule(this),
			data : new DataModule(),
			render : new RenderModule(this),
			connection: new ConnectionModule(this),
			search : new SearchModule(this),
			zoom : new ZoomModule(this),
			design : new DesignModule(this),
			message : new MessageModule(this),
			helper : new HelperModule(),
		}

		this.moduleLoader = new ModuleLoader(this);
	}

    load () {
        const schemaId = this.config.schemaId || this.getSchemaIdFromUrl();
        if (!schemaId) return this.error('Empty schema id.');
        this.loadSchema(schemaId);
        return this;
    }

    loadCurrentSchema() {
        this.modules.request.get('/schemas/current', {}, (response) => {
            if (!response.has_schemas) {
                this.renderEmptyState();
            } else {
                this.modules.data.setData(response.schema);
                this.init();
            }
        });
    }

    loadSchema(schemaId) {
        this.modules.request.get(`/schemas/${schemaId}`, {}, (response) => {
            this.modules.data.setData(response);
            this.init();
        });
    }

    renderEmptyState() {
        const container = this.container;
        container.innerHTML = `
            <div class="empty-state">
                <h2>У вас еще нет схемы</h2>
                <p>Создайте свою первую организационную схему</p>
                <button id="oc-btn-new-schema" class="btn btn-primary">Создать схему</button>
            </div>
        `;

        document.getElementById('oc-btn-new-schema').addEventListener('click', () => {
            this.createDefaultSchema();
        });
    }

    createDefaultSchema() {
        this.modules.request.post('/schemas/create', {}, (response) => {
            if (response.schema) {
                this.modules.data.setData(response.schema);
                this.init();
            }
        });
    }

    init () {
        Object.values(this.modules).forEach(module => {
            if (module.init) module.init();
        });

        // this.moduleLoader.loadModules();

        return this;
    }

	refresh () {
		Object.values(this.modules).forEach(module => {
			if (module.destroy) module.destroy();
			if (module.init) module.init();
		});
		return this;
	}

	createElement(tag, options = {}) {
		const el = document.createElement(tag);
		if (options.id) el.id = options.id;
		if (options.class) el.className = options.class;
		if (options.title) el.title = options.title;
		if (options.type) el.type = options.type;
		if (options.src) el.src = options.src;
		if (options.data) {
			for (const [key, value] of Object.entries(options.data)) {
				el.dataset[key] = value;
			}
		}
		if (options.style) el.style = options.style;
		if (options.html) el.innerHTML = options.html;
		if (options.onClick) el.addEventListener('click', options.onClick);
		if (options.onChange) el.addEventListener('change', options.onChange);
		if (options.parent) {
			options.prepend ? options.parent.prepend(el) : options.parent.appendChild(el);
		}
		return el;
	}

	generateUniqueId () {
		return Date.now().toString(36) + Math.random().toString(36).substr(2, 9);
	}

    getSchemaIdFromUrl() {
        const match = window.location.pathname.match(/\/schemas?\/([a-f0-9-]+)/i);
        return match ? match[1] : null;
    }

	screenshot (selector) {
		const element = document.querySelector(selector);
		if (!element) return this.error(`Элемент "${selector}" не найден`);

		const tempContainer = document.createElement('div');
		tempContainer.style.cssText = `
			position: fixed;
			left: -9999px;
			top: -9999px;
		`;

		const clone = element.cloneNode(true);
		clone.style.cssText = `
			background-color: #fff;
		`;
		tempContainer.appendChild(clone);
		document.body.appendChild(tempContainer);


		const width = clone.scrollWidth;
		const height = clone.scrollHeight;

		const options = {
			backgroundColor: '#fff',
			quality: 1.0,
			canvasWidth: width,
			canvasHeight: height,
			pixelRatio: 2,
			style: {
				backgroundColor: '#fff',
				width: `${width}px`,
				height: `${height}px`
			}
		};

		htmlToImage.toPng(clone, options)
			.then(dataUrl => {
				document.body.removeChild(tempContainer);

				const preview = document.createElement('div');
				preview.style.cssText = `
					position: fixed;
					bottom: 20px;
					right: 20px;
					width: 300px;
					height: 200px;
					background: white;
					border: 2px solid #007bff;
					border-radius: 8px;
					box-shadow: 0 4px 12px rgba(0,0,0,0.2);
					z-index: 9999;
					overflow: hidden;
					display: flex;
					align-items: center;
					justify-content: center;
					transition: opacity 0.5s ease;
				`;

				const img = document.createElement('img');
				img.src = dataUrl;
				img.style.cssText = `
					max-width: 100%;
					max-height: 100%;
					object-fit: contain;
				`;

				preview.appendChild(img);
				document.body.appendChild(preview);

				const link = document.createElement('a');
				link.download = `screenshot.png`;
				link.href = dataUrl;
				document.body.appendChild(link);
				link.click();
				document.body.removeChild(link);

				setTimeout(() => {
					preview.style.opacity = '0';
					setTimeout(() => {
						if (document.body.contains(preview)) {
							document.body.removeChild(preview);
						}
					}, 500);
				}, 3000);
			})
			.catch(error => {
				document.body.removeChild(tempContainer);
				this.error('Ошибка при создании скриншота:', error);
			});
	}

    log (message, type = 'info') {
        console[type]('[OrgChart] - ' + message);
    }

    error (message) {
        this.log(message, 'error');
    }

}

class ModuleLoader {
	constructor(orgChart) {
		this.orgChart = orgChart;
	}

	loadModules () {
		this.orgChart.modules.request.send({
			action: 'tariff/modules',
		}, (response) => {
			if (!response.data) return;
			for (const [moduleName, moduleCode] of Object.entries(response.data)) {
				if (!this.orgChart.modules[moduleName]) {
					this.loadModule(moduleName, moduleCode);
				}
			}
		});


	}

	loadModule(name, encodedCode) {
		try {
			const code = atob(encodedCode);
			const ModuleClass = new Function('orgChart', code);
			if (typeof ModuleClass === 'function') {
				this.orgChart.modules[name] = new ModuleClass(this.orgChart);
			} else if (ModuleClass && typeof ModuleClass === 'object') {
				this.orgChart.modules[name] = ModuleClass;
			} else {
				return console.error(`Module ${name} returned invalid type`);
			}

			if (this.orgChart.modules[name].init) {
				this.orgChart.modules[name].init();
			}
		} catch (error) {
            this.orgChart.error(`Failed to load module ${name}:`, error);
		}
	}
}

class DataModule {

	setData (data) {
		return this.data = data;
	}

	getData () {
		return this.data;
	}

    getSchemaId () {
        return this.data?.id;
    }

	getOrganization () {
		return this.data?.organization;
	}

	setOrganization (key, value) {
		this.data.organization[key] = value;
	}

	filterObjects (data, filters = {}, sorts = {}, map = null) {
		const filtered = data.filter(item => {
			return Object.keys(filters).every(key => {
				const condition = filters[key];
				if (typeof condition === 'function') {
					return condition(item);
				} else {
					return item[key] === condition;
				}
			});
		});

		const sortKey = Object.keys(sorts)[0];
		if (sortKey) {
			const order = sorts[sortKey];
			const ascending = order === true || order === 'ASC';

			return filtered.sort((a, b) => {
				if (a[sortKey] < b[sortKey]) return ascending ? -1 : 1;
				if (a[sortKey] > b[sortKey]) return ascending ? 1 : -1;
				return 0;
			});
		}

		if (typeof map === 'function') return filtered.map(map);

		return filtered;
	}

	addDepartment (data) {
		this.data.departments.push(Object.assign(data, {
			order: this.data.departments.filter(dept => dept.parentId === data.parentId).length
		}));
	}

	filterDepartments (filters = {}, sorts = {}, map = null) {
		return this.filterObjects(this.data.departments, filters, sorts, map);
	}

	findDepartment (value) {
		return this.data.departments.find(dep => dep.id === value);
	}

	issetDepartments () {
		return this.data?.departments?.length > 0;
	}

	countDepartments () {
		return this.issetDepartments() ? this.data.departments.length : 0
	}

	addEmployee (data) {
		this.data.employees.push(data);
	}

	filterEmployees (filters = {}, sorts = {}, map = null) {
		return this.filterObjects(this.data.employees, filters, sorts, map);
	}

	findEmployee (value) {
		return this.data.employees.find(emp => emp.id === value);
	}

	freeEmployees () {
		return this.filterEmployees({
			customFilter: emp => emp.parentId == null && emp.manager == null
		});
	}

	issetEmployees () {
		return this.data?.employees?.length > 0;
	}

	countEmployees () {
		return this.issetEmployees() ? this.data.employees.length : 0
	}

	countFreeEmployees () {
		return this.issetEmployees() ? this.freeEmployees().length : 0
	}

	setEmployees (employees) {
		return this.data.employees = employees;
	}

	filterVacancies (filters = {}, sorts = {}, map = null) {
		return this.filterObjects(this.data.vacancies, filters, sorts, map);
	}

	findVacancy (value) {
		return this.data.vacancies.find(vac => vac.id === value);
	}

	addVacancy (data) {
		this.data.vacancies.push(data);
	}

	issetVacancies () {
		return this.data?.vacancies?.length > 0;
	}

	removeByData (data) {
		const type = data.type;
		if (!this.data[type]) return false;

		const index = this.data[type].findIndex(obj => obj.id === id);
		if (index !== -1) {
			this.data[type].splice(index, 1);
			return;
		}

		return false;
	}

	removeById (id) {
		let index;

		for (const type of ['departments', 'employees', 'vacancies']) {
			index = this.data[type].findIndex(obj => obj.id === id);
			if (index !== -1) {
				this.data[type].splice(index, 1);
				return;
			}
		}

		return false;
	}

}

class RenderModule {

	constructor (orgChart) {
		this.orgChart = orgChart;
		this.nodes = new Map();

		this.config = {
			defaultColor: '112e68',
			investorColor: '78BAC6',
			defaultAvatar: '/images/schema/default/avatar.svg',
			palette: [
				'c5c5b9','9c8f89','746660','e3d99e','d4cc84',
				'8e8178','8f746b','503d3f','80bdae','5ca189',
				'7c7b76','5e5654','413f40','78bac6','5797a0',
				'c88a8d','b48285','713743','90c0cc','71aab5',
				'e3596f','c3435f','993746','a4adc7','8892b5',
				'd95177','a23751','61303c','a09caf','807d90',
			]
		}
	}

	init () {
		this.modData = this.orgChart.modules.data;
		this.modDesign = this.orgChart.modules.design;
		this.modSearch = this.orgChart.modules.search;
		this.modEdit = this.modDesign.modules.edit;
		this.modHelper = this.orgChart.modules.helper;
		this.modRequest = this.orgChart.modules.request;
		this.clearContainer();
		this.renderInvestors();
		this.renderOrganization();
		this.renderDepartments();
	}

	clearContainer () {
		this.orgChart.container.innerHTML = '';
		this.nodes.clear();
		this.renderHeader();
		this.renderControls();
		this.orgChart.wrapper = this.orgChart.createElement('div', {
			parent: this.orgChart.container,
			class: 'oc-wrapper',
		});
	}

	renderHeader () {
		const header = this.orgChart.createElement('div', {
			parent: this.orgChart.container,
			class: 'oc-header',
			html: `<div class="oc-header-info"></div>`
		});

		if (this.orgChart.header) this.orgChart.header.replaceWith(header);
		this.orgChart.header = header;

		this.renderOrganizationLogo();
		this.renderOrganizationName();

		this.orgChart.headerActivity = this.orgChart.createElement('div', {
			parent: this.orgChart.header,
			class: 'oc-header-activity',
		});
	}

	renderOrganizationLogo () {
		const organization = this.modData.getOrganization();

		if (this.comLogo) this.comLogo.remove();
		this.comLogo = this.orgChart.createElement('div', {
			parent: this.orgChart.header.querySelector('.oc-header-info'),
			class: 'oc-company-logo',
			html: `<img src ="${organization.logo || '/images/schema/default/avatar.svg'}" alt="${organization.name}">`,
		});

		if (this.orgChart.design) {
			this.comLogo.addEventListener('click', (e) => this.modEdit.uploadCompanyLogo(e));
			this.comLogo.innerHTML += '<div class="oc-company-logo-upload"><svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 7h1a2 2 0 0 0 2 -2a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-9a2 2 0 0 1 2 -2" /><path d="M9 13a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" /></svg></div>';
		}
	}

	renderOrganizationName () {
		const name = this.orgChart.createElement('div', {
			parent: this.orgChart.header.querySelector('.oc-header-info'),
			class: 'oc-company-name',
			html: this.modData.getOrganization().name,
		});

		if (this.orgChart.design) {
			name.classList.add('iedit');
			new InlineEditor(name, {
				on: {
					change: (element, newValue, oldValue) => {
                        this.modRequest.put(
                            this.modRequest.schemaUrl('/organization/field'),
                            { field: 'name', value: newValue },
                            (response) => {
                                if (response.success) {
                                    this.modData.setOrganization('name', newValue);
                                    this.renderHeader();
                                }
                            }
                        );
					}
				}
			});
		}
	}

	renderControls () {
		this.orgChart.controls = this.orgChart.createElement('div', {
			parent: this.orgChart.container,
			class: 'oc-controls',
		});

		const more = this.orgChart.createElement('div', {
			parent: this.orgChart.controls,
			class: 'oc-control-item',
		});

		this.orgChart.createElement('button', {
			parent: more,
			class: 'oc-control-button-brief',
			title: 'Больше',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 6l-6 6l6 6v-12" /></svg><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>',
			onClick: (e) => {
				e.target.closest('button').classList.toggle('opened');
				this.renderBrief();
			}
		});
	}

	renderBrief () {
		if (this.orgChart.brief) {
			this.orgChart.brief.remove();
			this.orgChart.brief = null;
			return;
		}

		this.orgChart.brief = this.orgChart.createElement('div', {
			parent: this.orgChart.controls,
			id: 'oc-brief',
		});

		if (!this.orgChart.design) {
			this.renderBriefTime();
			this.renderBriefStatistic();
		} else {
			const uploadEmployees = this.orgChart.createElement('div', {
				parent: this.orgChart.brief,
				class: 'oc-brief-upload oc-brief-short',
				html: '<p class="oc-brief-title">Импорт данных</p>'
			});
			this.btnLoadEmployees = this.orgChart.createElement('div', {
				parent: uploadEmployees,
				class: 'oc-upload-employees',
				html: `
					<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 3v4a1 1 0 0 0 1 1h4" /><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z" /><path d="M12 11v6" /><path d="M9.5 13.5l2.5 -2.5l2.5 2.5" /></svg>
					<div class="oc-employees-count">${this.modData.countEmployees()}</div>
				`,
				onClick: () => this.modDesign.modules.employees.onClickUpload()
			});
			this.renderDesignerControl();
		}
	}

	renderBriefTime () {
		if (this.briefTimeUpdateTimeOut) clearTimeout(this.briefTimeUpdateTimeOut);
		if (this.briefTimeUpdateTimeInterval) clearInterval(this.briefTimeUpdateTimeInterval);

		const briefTime = this.orgChart.brief.querySelector('.oc-brief-dt');
		if (briefTime) briefTime.remove();

		const now = new Date();

		this.orgChart.createElement('div', {
			parent: this.orgChart.brief,
			class: 'oc-brief-dt oc-brief-short',
			html: `
				<p class="oc-brief-title">Сегодня</p>
				<div class="oc-brief-datefull">
					<span class="oc-brief-date">${now.getDate()}</span>
					<span class="oc-brief-mounth">${this.modHelper.getMonthName(now.getMonth())}</span>
					<span class="oc-brief-year">'${now.getFullYear().toString().slice(-2)}</span>
				</div>
				<div class="oc-brief-time">${now.getHours().toString().padStart(2, '0')}:${now.getMinutes().toString().padStart(2, '0')}</div>
			`
		});

  		const msUntilNextMinute = (60 - now.getSeconds()) * 1000 - now.getMilliseconds();
		this.briefTimeUpdateTimeOut = setTimeout(() => {
			this.renderBriefTime();
			this.briefTimeUpdateTimeInterval = setInterval(() => this.renderBriefTime(), 10 * 1000);
		}, msUntilNextMinute);
	}

	renderBriefStatistic () {
		const statictic = this.orgChart.createElement('div', {
			parent: this.orgChart.brief,
			class: 'oc-brief-bottom',
			html: `
				<p class="oc-brief-title">События</p>
				<div class="oc-brief-statistic-list"></div>
			`
		});

		const staticticList = statictic.querySelector('.oc-brief-statistic-list');

		const statictics = [
			{name: 'День рождения', filter: {customFilter: emp =>
				emp.dob.slice(5, 10) === (new Date()).toISOString().slice(5, 10) && emp.parentId
			}},
			{name: 'В отпуске', filter: {customFilter: emp =>
				emp.status === 'vacation' && emp.parentId
			}},
			{name: 'Новых сотрудников', filter: {customFilter: emp => {
				if (!emp.parentId) return false;
				const hire = new Date(emp.hire_date);
				const threeMonthsLater = new Date(hire.getFullYear(), hire.getMonth() + 3, hire.getDate());
				return (new Date() < threeMonthsLater);
			}}},
		];

		statictics.forEach(statictic => {
			let result = this.modData.filterEmployees(statictic.filter);
			this.orgChart.createElement('p', {
				parent: staticticList,
				html: `<span>${statictic.name}:</span> <span>+ ${result.length} чел.</span>`,
				onClick: () => {
					if (result.length === 0) return;
					setTimeout(() => {
						this.modSearch.renderResults(result, false);
						this.modSearch.moveToElement(this.orgChart.brief);
					}, 0);
				}
			});
		});
	}

	renderDesignerControl () {
		const bottom = this.orgChart.createElement('div', {
			parent: this.orgChart.brief,
			class: 'oc-brief-bottom',
			html: `
				<p class="oc-brief-title">Инструменты</p>
			`
		});

		const container = this.orgChart.createElement('div', {
			parent: bottom,
			class: 'oc-brief-control',
		});

		const group1 = this.orgChart.createElement('div', {
			parent: container,
			class: 'oc-brief-control-group',
			html: '<p class="oc-brief-control-group-title">Посмотреть</p>'
		});

		this.orgChart.createElement('button', {
			parent: group1,
			title: 'Предпросмотр',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" /></svg>',
			onClick: () => {
                window.open('/editor?view=true', '_blank');
			}
		});

		if (typeof htmlToImage !== 'undefined') {
			this.orgChart.createElement('button', {
				parent: group1,
				title: 'Сделать скриншот',
				html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 7h1a2 2 0 0 0 2 -2a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-9a2 2 0 0 1 2 -2" /><path d="M9 13a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" /></svg>',
				onClick: () => {
					this.orgChart.screenshot('.oc-wrapper');
				}
			});
		}

		const group2 = this.orgChart.createElement('div', {
			parent: container,
			class: 'oc-brief-control-group',
			html: '<p class="oc-brief-control-group-title">Опубликовать</p>'
		});

		this.orgChart.createElement('button', {
			parent: group2,
			title: 'Опубликовать',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 4h10l4 4v10a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2" /><path d="M12 14m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M14 4l0 4l-6 0l0 -4" /></svg>',
			onClick: () => {
                this.modRequest.post(
                    this.modRequest.schemaUrl('/publish'),
                    {},
                    (response) => {
                        if (response.success) window.open('/', '_blank');
                    }
                );
			}
		});

		this.orgChart.createElement('button', {
			parent: group2,
			title: 'Экспорт',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 3v4a1 1 0 0 0 1 1h4" /><path d="M11.5 21h-4.5a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v5m-5 6h7m-3 -3l3 3l-3 3" /></svg>',
			onClick: () => {
                window.open(this.modRequest.schemaUrl('/export'), '_blank');
			}
		});

		const group3 = this.orgChart.createElement('div', {
			parent: container,
			class: 'oc-brief-control-group',
			html: '<p class="oc-brief-control-group-title">Очистить</p>'
		});

		this.orgChart.createElement('button', {
			parent: group3,
			title: 'Очистить все',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path stroke="red" d="M3 8v8h2a2 2 0 0 0 2 -2v-4a2 2 0 0 0 -2 -2z" /><path stroke="red" d="M14 8h-4v8h4" /><path stroke="red" d="M10 12h2.5" /><path stroke="red" d="M17 8v8h4" /></svg>',
			onClick: () => {
                if (confirm('Вы уверены? Все отделы, сотрудники и вакансии будут удалены. Отменить нельзя.')) {
                    this.modRequest.delete(
                        this.modRequest.schemaUrl('/clear'),
                        (response) => {
                            if (response.success && response.schema) {
                                this.modData.setData(response.schema);
                                this.orgChart.refresh();
                                this.orgChart.modules.message.success('Схема очищена');
                            }
                        }
                    );
                }
			}
		});
	}

	renderInvestors () {
		if(!this.modData.issetEmployees()) return;
		const investors = this.modData.filterEmployees({type: 'investor'});
		if (!investors.length) return;

		const groupContainer = this.renderGroup(this.orgChart.wrapper, 'directors');

		investors.forEach(investor => {
			this.renderInvestor(investor, groupContainer);
		});
	}

	renderInvestor (investor, container) {
		investor.color = investor.color || this.config.investorColor;

		const investElement = this.orgChart.createElement('div', {
			parent: container,
			class: this.orgChart.config.cardClass,
			title: investor.name,
			style: `--card-color:#${investor.color};`,
			data: {
				id: investor.id,
				type: 'user',
			},
			html: `
				<span class="head"></span>
				<div class="body">
					<div class="flx common">
						${this.renderPhoto(investor.photo)}
						<div class="info">
							<p class="name">${investor.name}</p>
							<p class="position">${investor.position}</p>
						</div>
					</div>
				</div>
			`
		});

		return investElement;
	}

	renderOrganization () {
		const organization = this.modData.getOrganization();
		if (!organization) return;

		organization.color = organization.color || this.config.defaultColor;

		let orgDirector;
		if (organization.managerId) {
			orgDirector = this.modData.findEmployee(organization.managerId);
		}
		if (orgDirector === undefined) orgDirector = {};

		const orgElement = this.orgChart.createElement('div', {
			parent: this.orgChart.wrapper,
			class: this.orgChart.config.cardClass,
			title: organization.name,
			data: {
				id: organization.id,
				type: 'company'
			},
			style: `--card-color:#${organization.color};`,
			html: `
				<div class="head"><p class="oc-organization-name">${organization.name}</p></div>
				<div class="body">
					<div class="flx common">
						${this.renderPhoto(orgDirector.photo)}
						<div class="info">
							<p class="name">${orgDirector.name || ''}</p>
							<p class="position">${orgDirector.position || ''}</p>
						</div>
					</div>
					${this.addPhone(orgDirector.phone)}
					${this.addEmail(orgDirector.email)}
					<div class="flx">
						<a href="users/profile?user=${orgDirector.id}&color=${organization.color}" target="_blank" class="detail">Подробнее<span></span></a>
					</div>
				</div>
			`
		});

		this.nodes.set(organization.id, orgElement);

		this.renderEmployeesBlock(organization, orgElement);

		return orgElement;
	}

	renderDepartments () {
		if (!this.modData.issetDepartments()) return;
		const rootDepartments = this.modData.filterDepartments({
            customFilter: (dep) => dep.parentId === null
        }, {order: true});
		if (rootDepartments.length === 0) return;

		const groupsContainer = this.renderGroups(this.orgChart.wrapper);
		var groupContainer = this.renderGroup(groupsContainer);

		rootDepartments.forEach(dept => {
			this.renderDepartment(dept, groupContainer, 0);
		});
	}

	renderGroups (container) {
		let groupsContainer;
		groupsContainer = container.querySelector(`.${this.orgChart.config.groupsClass}`);
		if (!groupsContainer) {
			groupsContainer = this.orgChart.createElement('div', {
				parent: container,
				class: this.orgChart.config.groupsClass,
			});
		}

		return groupsContainer;
	}

	renderGroup (container, type = '') {
		let groupContainer;
		groupContainer = container.querySelector(`.${this.orgChart.config.groupClass}[data-type="' + type + '"]`);
		if (!groupContainer) {
			groupContainer = this.orgChart.createElement('div', {
				parent: container,
				class: this.orgChart.config.groupClass,
			});
			if (type) groupContainer.dataset.type = type;
		}

		return groupContainer;
	}

	renderDepartment (department, container, level = 0) {
		department.color = department.color || this.config.defaultColor;

		const cardParent = this.orgChart.createElement('div', {
			parent: container,
			class: 'card-parent' + (this.orgChart.design ? ' active' : ''),
		});

		const deptElement = this.orgChart.createElement('div', {
			parent: cardParent,
			class: this.orgChart.config.cardClass,
			data: {
				id: department.id,
				type: 'group'
			},
			style: `--card-color:#${department.color};`,
			html: `
				${level === 0 ? `<div class="connection"></div>` : ``}
				<div class="head"><p class="oc-department-name">${department.name}</p></div>
				<div class="body">
					<div class="number">
						Внутренний номер отдела:
						<p class="oc-department-phone">${department.phone}</p>
					</div>
					${this.addAddress(department.address)}
					${this.addEmail(department.email)}
				</div>
			`
		});

		this.nodes.set(department.id, deptElement);

		this.renderEmployeesBlock(department, deptElement);
		this.addInfo(department, deptElement);

		let childDepartments = [];
		if (this.modData.issetDepartments()) {
			childDepartments = this.modData.filterDepartments({parentId: department.id}, {order: 'ASC'})
		}
		let manager;
		let childEmployees = [];
		if (this.modData.issetEmployees()) {
			manager = this.modData.findEmployee(department.managerId);
			childEmployees = this.modData.filterEmployees({parentId: department.id}, { order: 'ASC' });
		}
		let childVacancies = [];
		if (this.modData.issetVacancies()){
			childVacancies = this.modData.filterVacancies({parentId: department.id}, { order: 'ASC' });
		}

		if (!this.orgChart.design) {
			this.orgChart.createElement('div', {
				parent: deptElement,
				class: 'arrow',
				html: `
					<svg width="19" height="12" viewBox="0 0 19 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15.4108 1.15611C16.1671 0.399784 17.398 0.399784 18.1543 1.15611C18.9107 1.91245 18.9107 3.14334 18.1543 3.89967L11.0656 10.9884C10.3092 11.7447 9.07835 11.7447 8.32201 10.9884L1.23326 3.89967C0.476933 3.14334 0.476933 1.91245 1.23326 1.15611C1.9896 0.399784 3.22049 0.399784 3.97682 1.15611L9.69379 6.87309L15.4108 1.15611Z"></path></svg>
					<div class="point"><span></span></div>
				`,
				onClick: (event) => {
					this.toggleParentBlock(event.target.closest('.card-parent'));
				}
			});
		}

		if (manager) {
			if (!manager.color) manager.color = department.color;
			this.renderManager(manager, cardParent)
		}

		if (childDepartments.length) {
			const groupsContainer = this.renderGroups(cardParent);
			const groupContainer = this.renderGroup(groupsContainer);
			childDepartments.forEach(child => {
				if (!child.color) child.color = department.color;
				this.renderDepartment(child, groupContainer, level + 1);
			});
		}

		if (childEmployees.length || childVacancies.length) {
			const groupsContainer = this.renderGroups(cardParent);
			if (childVacancies.length && childVacancies.length) {
				const groupContainer = this.renderGroup(groupsContainer, 'vacancies');
				childVacancies.forEach(vacancy => {
					if (!vacancy.color) vacancy.color = department.color;
					this.renderVacancy(vacancy, groupContainer, department, level + 1);
				});
			}
			if (childEmployees.length) {
				const groupContainer = this.renderGroup(groupsContainer, 'users');
				childEmployees.forEach(employee => {
					if (!employee.color) employee.color = department.color;
					this.renderEmployee(employee, groupContainer, department, level + 1);
				});
			}
		}

	}

	renderManager (manager, container) {
		const preview = this.orgChart.design || new URLSearchParams(window.location.search).get('view');
		const mgrElement = this.orgChart.createElement('div', {
			parent: container,
			class: this.orgChart.config.cardClass + ' card-manager',
			title: manager.name,
			data: {
				id: manager.id,
				type: 'user',
			},
			style: `--card-color:#${manager.color};`,
			html: `
				<span class="head"></span>
				<div class="body">
					<div class="flx common">
						${this.renderPhoto(manager.photo)}
						<div class="info">
							<p class="oc-employee-name">${manager.name}</p>
							<p class="position oc-employee-position">${manager.position}</p>
						</div>
					</div>
					${this.addPhone(manager.phone)}
					${this.addMobile(manager.mobile)}
					${this.addEmail(manager.email)}
					${this.addStaff(manager.manager)}
					<div class="flx">
						<a href="users/profile?user=${manager.id}${preview ? '&mode=preview' : ''}" class="detail" target="_blank">Подробнее<span></span></a>
					</div>
				</div>
				<div class="point"><span></span></div>
			`
		});

		this.nodes.set(manager.id, mgrElement);

		return mgrElement;
	}

	renderVacancy (vacancy, container) {
		const vcnElement = this.orgChart.createElement('div', {
			parent: container,
			class: this.orgChart.config.cardClass,
			title: vacancy.name,
			data: {
				id: vacancy.id,
				type: 'vacancy',
			},
			style: `--card-color:#${vacancy.color};`,
			html: `
				<span class="head"></span>
				<div class="body">
					<div class="flx common">
						${this.renderPhoto(vacancy.photo)}
						<div class="info">
							<p class="name oc-vacancy-name">${vacancy.name}</p>
						</div>
					</div>
				</div>
			`
		});

		this.nodes.set(vacancy.id, vcnElement);

		return vcnElement;
	}

	renderEmployee (employee, container, department) {
		if (employee.disabled) return;
		const preview = this.orgChart.design || new URLSearchParams(window.location.search).get('view');

		const empElement = this.orgChart.createElement('div', {
			parent: container,
			class: this.orgChart.config.cardClass,
			title: employee.name,
			data: {
				id: employee.id,
				type: 'user',
			},
			style: `--card-color:#${employee.color};`,
			html: `
				${this.addStatuses(employee)}
				<span class="head"></span>
				<div class="body">
					<div class="flx common">
						${this.renderPhoto(employee.photo)}
						<div class="info">
							<p class="oc-employee-name">${employee.name}</p>
							<p class="position oc-employee-position">${employee.position}</p>
						</div>
					</div>
					${this.addPhone(employee.phone)}
					${this.addMobile(employee.mobile)}
					${this.addEmail(employee.email)}
					${this.addStaff(department.managerId)}
					<div class="oc-card-links flx">
						<a href="users/profile?user=${employee.id}${preview ? '&mode=preview' : ''}" class="detail" target="_blank">Подробнее<span></span></a>
					</div>
				</div>
			`
		});

		this.addAward(employee, empElement);

		this.nodes.set(employee.id, empElement);

		return empElement;
	}

	renderEmployeesBlock (department, deptElement) {
		const childDeps = this.getAllChildDepartments(department.id);
		if (!childDeps) return;
		const deptIds = [department.id, ...childDeps.map(dep => dep.id)];

		let employees = {};
		if (this.modData.issetEmployees()) {
			employees = this.modData.filterEmployees({
				customFilter: emp => emp.parentId !== null && deptIds.includes(emp.parentId)
			});
			const managersIds = this.modData.getData().departments
				.filter(dep => dep.managerId !== undefined && dep.managerId !== null && deptIds.includes(dep.id))
				.map(dep => dep.managerId);
			const managers = this.modData.filterEmployees({isManager: emp => managersIds.includes(emp.id)});
			employees.push(...managers);
		}

		this.orgChart.createElement('div', {
			parent: deptElement.querySelector('.body'),
			class: 'employees',
			html: `
				<p class="label">Сотрудники</p>
				<div class="flx">
					<div class="users"></div>
					<div class="count">${employees.length || 0}</div>
					<p>Сотрудников</p>
				</div>
			`
		});

		const list = deptElement.querySelector('.users');

		if (employees.length) {
			employees.slice(0, 4).forEach(employee => {
				list.insertAdjacentHTML('beforeend', `
					<a href="users/profile?user=${employee.id}&color=${employee.color}" title="${employee.name}" target="_blank">
						<img src="${employee.photo || this.config.defaultAvatar}" alt="">
					</a>
				`);
			});
		}

		if (this.orgChart.design) {
			this.orgChart.createElement('span', {
				parent: deptElement.querySelector('.count'),
				title: 'Добавить сотрудников',
				class: 'add',
				html: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M12 5l0 14"></path><path d="M5 12l14 0"></path></svg>`,
				onClick: (e) => this.orgChart.modules.design.modules.employees.addEmployer(e, department)
			});
		}
	}

	getAllChildDepartments (parentId) {
		if (!this.modData.issetDepartments()) return null;
		const children = this.modData.filterDepartments({parentId: parentId});
		let allChildren = [...children];

		for (const child of children) {
			allChildren = allChildren.concat(this.getAllChildDepartments(child.id));
		}
		return allChildren;
	}

	addStatuses(object) {
		const statuses = object.status ? [object.status] : [];
		if (object.dob) {
			const dob = new Date(object.dob);
			const today = new Date();
			if (today.getMonth() === dob.getMonth() && today.getDate() === dob.getDate()) statuses.push('dob');
		}
		if (object.hire_date) {
			const hire = new Date(object.hire_date);
			const threeMonthsLater = new Date(hire.getFullYear(), hire.getMonth() + 3, hire.getDate());
			if (new Date() < threeMonthsLater) statuses.push('new');
		}

		if (!statuses.length) return '';
		const statusMap = {
			vacation: {color: '112e68', ru: 'В отпуске'},
			sick: {color: '5ba189', ru: 'Болеет'},
			dob: {color: '5ba189', ru: 'День Рождения'},
			new: {color: '1ca400', ru: 'Новый'},
		}

		let html = '';
		for (const status of statuses) {
			const data = statusMap[status];
			if (!data) continue;
			html += `<span class="oc-status-card" style="background-color: #${data.color}">${data.ru}</span>`;
		}
		if (html !== '') html = `<div class="oc-statuses-card">${html}</div>`;

		return html;
	}

	addPhone (phone, $require = true) {
		return ($require || phone) ? `<div class="oc-contact"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2" /></svg></svg><p class="oc-employee-phone">${phone || ''}</p></div>` : '';
	}

	addMobile (phone, $require = true) {
		return ($require || phone) ? `<div class="oc-contact"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 5a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2v-14" /><path d="M11 4h2" /><path d="M12 17v.01" /></svg><p class="oc-employee-mobile">${phone || ''}</p></div>` : '';
	}

	addEmail (email) {
		return `<div class="oc-contact"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10" /><path d="M3 7l9 6l9 -6" /></svg><p class="oc-employee-email"><a ${email ? `href="mailto:${email}"` : ''}>${email || ''}</a></p></div>`;
	}

	addAddress (address) {
		return `<div class="oc-contact"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M21 3l-6.5 18a.55 .55 0 0 1 -1 0l-3.5 -7l-7 -3.5a.55 .55 0 0 1 0 -1l18 -6.5" /></svg><p>${address || ''}</p></div>`;
	}

	addStaff (managerId) {
		if (!managerId) return '';
		const manager = this.modData.findEmployee(managerId);
		if (!manager) return '';
		return `<div class="oc-contact"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M13.163 2.168l8.021 5.828c.694 .504 .984 1.397 .719 2.212l-3.064 9.43a1.978 1.978 0 0 1 -1.881 1.367h-9.916a1.978 1.978 0 0 1 -1.881 -1.367l-3.064 -9.43a1.978 1.978 0 0 1 .719 -2.212l8.021 -5.828a1.978 1.978 0 0 1 2.326 0" /><path d="M12 13a3 3 0 1 0 0 -6a3 3 0 0 0 0 6" /><path d="M6 20.703v-.703a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v.707" /></svg><p class="staff">${manager.name}</p></div>`;
	}

	addAward (employee, card) {
		const awardEl = document.createElement('a');
		awardEl.className = 'award';

		if (this.orgChart.design) {
			const inpLoadAward = this.orgChart.createElement('input', {
				parent: awardEl,
				type: 'file',
				onChange: (e) => {
					const file = e.target.files[0];
					if (!file) return;
					const formData = new FormData();
					formData.append('file', file);
					formData.append('id', employee.id);
					formData.append('action', 'employee/award');
					this.orgChart.modules.request.send(formData);
				}
			});
			awardEl.addEventListener('click', (e) => {
				inpLoadAward.value = '';
				inpLoadAward.click();
			});
		} else if (employee.award) {
			awardEl.href = employee.award;
			awardEl.target = '_blank';
		} else {
			return;
		}

		card.querySelector('.oc-card-links').appendChild(awardEl);

		return awardEl;
	}

	addInfo (department, card) {
		if (!department.info && !this.orgChart.design) return;
		const emptyCls = 'empty';
		const info = this.orgChart.createElement('div', {
			parent: card.querySelector('.body'),
			class: 'oc-department-info' + (!department.info ? ' '+emptyCls : ''),
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9h.01" /><path d="M11 12h1v4h1" /><path d="M12 3c7.2 0 9 1.8 9 9s-1.8 9 -9 9s-9 -1.8 -9 -9s1.8 -9 9 -9z" /></svg>',
			onClick: (e) => {
                const popup = new PopupModule();
                const editorContainer = document.createElement('div');
                editorContainer.innerHTML = `<div id="quill-editor" class="oc-content-text" style="width:100%; height:300px;">${department.info || ''}</div>`;

                let quill = null;
                let hasChanges = false;

                popup.create(editorContainer, {
                    closeButton: true,
                    onOpen: () => {
                        quill = new Quill(`#quill-editor`, {theme: 'snow'});
                        quill.on('text-change', () => {
                            hasChanges = true;
                            department.info = quill.root.innerHTML;
                        });
                    },
                    onClose: () => {
                        if (quill) quill = null;
                        if (!hasChanges) return;

                        this.modRequest.put(
                            this.modRequest.schemaUrl(`/departments/${department.id}/field`),
                            { field: 'info', value: department.info },
                            (response) => {
                                if (response.success) {
                                    info.classList.toggle(emptyCls, !department.info);
                                }
                            }
                        );
                    }
                });
            }
		});
	}

	renderPhoto (image) {
		return `
			<div class="photo">
				<div class="inner">
					<img src="${image || this.config.defaultAvatar}" alt="">
				</div>
			</div>
		`;
	}

	toggleParentBlock (parent, forcy = false) {
		if (parent.classList.contains('active') && forcy) return;
		parent.classList.toggle('active');
		this.orgChart.modules.connection.init();
	}

	showCard (card) {
		let parent = card.parentElement;
		while (parent) {
			if (parent.classList.contains('card-parent')) {
				this.toggleParentBlock(parent, true);
			}
			parent = parent.parentElement;
		}
	}

	moveToCard (card) {
		this.showCard(card);

		// Получаем координаты элемента относительно контейнера
		const containerRect = this.orgChart.container.getBoundingClientRect();
		const cardRect = card.getBoundingClientRect();

		// Размеры контейнера
		const containerHeight = this.orgChart.container.clientHeight;
		const containerWidth = this.orgChart.container.clientWidth;

		// Расстояние от верхнего и левого края контейнера до элемента
		const offsetTop = cardRect.top - containerRect.top;
		const offsetLeft = cardRect.left - containerRect.left;

		// Вычисляем новые значения прокрутки так, чтобы элемент был по центру
		const targetScrollTop = offsetTop + this.orgChart.container.scrollTop - (containerHeight / 2) + (cardRect.height / 2);
		const targetScrollLeft = offsetLeft + this.orgChart.container.scrollLeft - (containerWidth / 2) + (cardRect.width / 2);

		this.orgChart.container.scrollTo({
			top: targetScrollTop,
			left: targetScrollLeft,
			behavior: 'smooth'
		});

		this.setActiveCard(card);
	}

	moveToCardById (id) {
		const card = this.nodes.get(id);
		if (!card) return;
		this.moveToCard(card);
	}

	setActiveCard (card) {
		const className = 'active';

		card.classList.add(className);

		if (this.cardActiveTimeout) clearTimeout(this.cardActiveTimeout);

		this.cardActiveTimeout = setTimeout(() => {
			card.classList.remove(className);
			this.cardActiveTimeout = null;
		}, 5000);

		const self = this;
		const handleClick = function(e) {
			if (!card.contains(e.target)) {
				card.classList.remove(className);

				if (self.cardActiveTimeout) {
					clearTimeout(self.cardActiveTimeout);
					self.cardActiveTimeout = null;
				}

				document.removeEventListener('click', handleClick);
			}
		};
		setTimeout(() => {
			document.addEventListener('click', handleClick);
		}, 100);
	}

}


class ConnectionModule {
	PointOffsetFromCard = 10;
	PointHeight = 8;
	PointLineHeight = 22;
	PointLineWidth = 2;
	LineHeight = 2;

	constructor (orgChart) {
		this.orgChart = orgChart;
	}

	init () {
		this.modData = this.orgChart.modules.data;
		const style = this.orgChart.wrapper.getAttribute('style');
		this.orgChart.wrapper.style = '';
		$('.' + this.orgChart.config.cardClass + ' .connection').each((index, el) => {
			this.drawConnect($(el));
		});
		this.orgChart.wrapper.style = style;
	}

	getParentCard ($el) {
		this.parCard = $el.closest(`.${this.orgChart.config.groupsClass}`).prev('.' + this.orgChart.config.cardClass);
		this.parCardWidth = this.parCard.outerWidth();
		this.parCardHeight = this.parCard.outerHeight();
		this.parCardLeft = this.parCard.offset().left;
		this.parCardTop = this.parCard.offset().top;
	}

	getChildren ($el) {
		this.Children = $el.closest(`.${this.orgChart.config.groupClass}`).children();
		this.countChildren = this.Children.length;
		this.countChildrenSide = 0;
		this.Children.each((index, child) => {
			if ((this.currCardLeft < this.parCardLeft && $(child).offset().left < this.parCardLeft) || (this.currCardLeft >= this.parCardLeft && $(child).offset().left >= this.parCardLeft)){
				this.countChildrenSide++;
			}
		});
		this.currCardSideLeft = this.currCardLeft < this.parCardLeft;
		if ($el.parent().parent().hasClass('card-parent')) {
			this.currCardIndex = $el.parent().parent().index();
		} else {
			this.currCardIndex = $el.parent().index();
		}
		this.currCardSideIndex = this.currCardSideLeft ? (this.countChildrenSide - this.currCardIndex - 1) : Math.abs(this.countChildren - this.countChildrenSide - this.currCardIndex);
	}

	drawConnect ($el) {
		$el.html('');
		this.getParentCard($el);
		this.currCardLeft = $el.offset().left;
		this.currCardTop = $el.offset().top;
		this.getChildren($el);
		this.spaceBetweenCard = Math.abs(this.parCardTop + this.parCardHeight - this.currCardTop);
		this.spaceBetweenPoint = this.spaceBetweenCard - this.PointHeight*2 - this.PointOffsetFromCard*2;
		this.currPointChild = $('<div>', {class:'point', 'data-conn': 'child'}).appendTo($el);
		this.currPointLineHeightChild = (this.spaceBetweenPoint / (this.countChildrenSide + 1)) * (this.currCardSideIndex + 1);
		this.currPointLineChild = $('<span>',{css:{
			height: this.currPointLineHeightChild
		}}).appendTo(this.currPointChild);
		this.currPointParent = $('<div>', {class:'point', 'data-conn': 'parent', css: {
			top:  (this.spaceBetweenCard - this.PointOffsetFromCard) * -1,
			left: (this.parCardWidth / (this.countChildren + 1)) * (this.currCardIndex + 1) + this.parCardLeft - this.currCardLeft
		}}).appendTo($el);
		this.currPointLineParent = $('<span>',{css:{
			height: this.spaceBetweenPoint - this.currPointLineHeightChild
		}}).appendTo(this.currPointParent);
		$('<div>',{class:'line', css: {
			width: Math.abs(this.currPointChild.offset().left - this.currPointParent.offset().left) + this.PointLineWidth,
			left: (this.currCardLeft < this.parCardLeft) ? 'calc(50% - 1px)' : 'auto',
			right: (this.currCardLeft < this.parCardLeft) ? 'auto' : 'calc(50% - 1px)',
			top: (this.PointOffsetFromCard + this.PointHeight + this.currPointLineHeightChild) * -1,
		}}).appendTo($el);
	}
}

class SearchModule {
	link = 'users/profile?user=';

	constructor (orgChart) {
		this.orgChart = orgChart;
        this.hasPendingChanges = false;
	}

	init () {
		this.needRefresh = false;
        this.modRequest = this.orgChart.modules.request;
		this.modData = this.orgChart.modules.data;
		this.modRender = this.orgChart.modules.render;
		this.modEmployees = this.orgChart.modules.design.modules.employees;
		this.modEditCard = this.orgChart.modules.design.modules.edit;
		this.modHelper = this.orgChart.modules.helper;
		this.drawForm();
		this.hotKeyCtrlF = document.addEventListener('keydown', (e) => {
			if (e.key === 'f' || e.key === 'F') {
				if (e.ctrlKey || e.metaKey) {
					e.preventDefault();
					this.input.focus();
				}
			}
		});
	}

	destroy () {
		document.removeEventListener('click', this.onSearchOutClick);
		document.removeEventListener('click', this.hotKeyCtrlF);
	}

	drawForm () {
		this.form = this.orgChart.createElement('form', {
			parent: this.orgChart.headerActivity,
			id: 'search',
		});

		this.input = document.createElement('input');
		this.input.type = 'text';
		this.input.name = 'search';
		this.input.placeholder = 'Введите текст для поиска';
		this.input.addEventListener('keyup', (event) => {
			if (event.target.value.length < 3) return this.output.innerHTML = '';;
			this.findResults(event.target.value);
		});

		this.form.appendChild(this.input);

		this.output = this.orgChart.createElement('div', {
			parent: this.form,
			class: 'oc_search_output'
		});

		this.onSearchOutClick = document.addEventListener('click', (event) => {
			if (this.output.contains(event.target)) return;

			this.output.innerHTML = '';
			this.input.value = '';
			if (this.needRefresh) {
				this.orgChart.refresh();
				this.needRefresh = false;
			}
		});
	}

	findResults (value) {
		this.output.innerHTML = '';
		this.searchValue = value;

		const empResults = this.findResultsInEmployees(this.searchValue);
		const depResults = this.findResultsInDepartments(this.searchValue);
		const vacResults = this.findResultsInVacations(this.searchValue);
		const results = [...empResults, ...depResults, ...vacResults];

		this.renderResults(results);

		this.checkValue = null;
	}

	findResultsInDepartments (searchValue) {
		if (!this.checkScope('departments')) return [];
		return this.findResultsIn('departments', {
			searchValue: searchValue,
			fieldsToSearch: ['name','phone','mobile','email','description'],
		});
	}

	findResultsInEmployees (searchValue) {
		if (!this.checkScope('employees')) return [];
		const depIds = this.findResultsIn('departments', {
			searchValue: searchValue,
			fieldsToSearch: ['name'],
			mapFn: dev => dev.id,
			fullInfo: false
		});

		return this.findResultsIn('employees', {
			searchValue: searchValue,
			fieldsToSearch: ['name','firstname','lastname','position','phone','mobile','postAddress','tags'],
			addFilter: depIds.length ? (item) => depIds.includes(item.parentId) : () => false
		});
	}

	findResultsInVacations (searchValue) {
		if (!this.checkScope('vacancies')) return [];
		return this.findResultsIn('vacancies', {
			searchValue: searchValue,
			fieldsToSearch: ['name'],
		});
	}

	findResultsIn (type, { searchValue, fieldsToSearch = [], mapFn = null, addFilter = null, fullInfo = true }) {
		let issetMethod = 'isset' + this.modHelper.upFirstLetter(type);
		let filterSpace = 'filter' + this.modHelper.upFirstLetter(type);
		let results = [];
		const matchInfoMap = new Map();
		searchValue = searchValue.toLowerCase();

		if (typeof this.modData[issetMethod] === 'function' && this.modData[issetMethod]()){
			const filters = [];

			if (fieldsToSearch.length) {
				filters.push(item => {
					let matchInfo = null;

					const isMatch = fieldsToSearch.some(field => {
						const val = item[field];
						if (val == null) return false;

						if (Array.isArray(val)) {
							const matchedItem = val.find(v => v.toString().toLowerCase().includes(searchValue));
							if (matchedItem) {
								matchInfo = { key: field, value: matchedItem };
								return true;
							}
						} else if (val.toString().toLowerCase().includes(searchValue)) {
							matchInfo = { key: field, value: val };
							return true;
						}
						return false;
					});

					if (isMatch && matchInfo) matchInfoMap.set(item.id, matchInfo);
					return isMatch;
				});
			}

			if (addFilter) filters.push(addFilter);

			results = this.modData[filterSpace]({
				customFilter: item => filters.some(f => f(item))
			}, {}, mapFn);
		}

		return fullInfo ? results.map(obj => ({
			item: obj,
			matchInfo: matchInfoMap.get(obj.id) || null,
			type: type,
		})) : results;
	}

	renderResults (results, fullInfo = true) {
		results.forEach(result => {
			this.renderResult(result, fullInfo);
		});
	}

	renderResult (summary, fullInfo = true) {
		const result = fullInfo ? summary.item : summary;

		const resultItem = this.orgChart.createElement('div', {
			parent: this.output,
			class: 'oc_search_result'
		});

		const cardData = this.orgChart.createElement('div', {
			parent: resultItem,
			class: 'oc_search_result_data'
		});

		this.orgChart.createElement('div', {
			class: 'oc_search_result_img',
			parent: cardData,
			html: `<img src="${result.photo || this.modRender.config.defaultAvatar}">`,
			style: 'border-color: #' + result.color
		});

		const match = summary.matchInfo;
		const cardInfo = this.orgChart.createElement('div', {
			class: 'oc_search_result_info',
			parent: cardData,
			html: `
				<p class="oc_search_result_position">${result.position}</p>
				${match ? `<p class="oc_search_result_key"><span>${ru[match.key]}:</span> ${match.value}</p>` : ''}
			`
		});

		this.orgChart.createElement('span', {
			parent: cardInfo,
			prepend: true,
			class: 'oc_search_result_name',
			html: `${result.name}`,
			onClick: () => {
				this.modRender.moveToCardById(result.id)
			}
		});

		if (this.orgChart.design) {
			let isActive = false;
			let action;
			switch (this.assignMode) {
				case 'manager':
					if (this.checkValue) isActive = result.id === this.checkValue;
					action = (e) => this.modEditCard.setManager(e, result);
					break;
				case 'director':
					isActive = result.type === 'investor';
					action = (e) => this.modEditCard.setDirector(e, result);
					break;
				case 'department':
					if (this.checkValue) isActive = result.id === this.checkValue;
					action = (e) => this.modEditCard.changeParent(e, result);
					break;
				default:
					if (this.checkValue) isActive = result.id === this.checkValue;
					action = (e) => this.modEmployees.setEmployer(e, result);
					break;
			}
			const cardChoose = this.orgChart.createElement('span', {
				parent: cardData,
				prepend: true,
				class: 'oc_search_result_choose' + (isActive ? ' active' : ''),
			});
			cardChoose.addEventListener('click', action);
			this.needRefresh = true;
		}

		this.orgChart.createElement('div', {
			parent: resultItem,
			class: 'oc_search_result_link',
			html: `<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-schema"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 2h5v4h-5z" /><path d="M15 10h5v4h-5z" /><path d="M5 18h5v4h-5z" /><path d="M5 10h5v4h-5z" /><path d="M10 12h5" /><path d="M7.5 6v4" /><path d="M7.5 14v4" /></svg>`,
			onClick: () => {
				this.modRender.moveToCardById(result.id)
			}
		});

		if (!this.orgChart.design) {
			const profileLink = this.orgChart.createElement('a', {
				parent: resultItem,
				class: 'oc_search_result_link',
				html: `<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-user-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" /><path d="M12 10m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0" /><path d="M6.168 18.849a4 4 0 0 1 3.832 -2.849h4a4 4 0 0 1 3.834 2.855" /></svg>`
			});
			profileLink.href = this.link + result.id;
			profileLink.target = '_blank';
		} else {
			this.orgChart.createElement('div', {
				parent: resultItem,
				class: 'oc_search_result_link',
				html: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 8v-2a2 2 0 0 1 2 -2h7a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-7a2 2 0 0 1 -2 -2v-2" /><path d="M3 12h13l-3 -3" /><path d="M13 15l3 -3" /></svg>`,
				onClick: () => {
					if (!result.email) return this.orgChart.modules.message.error('Не указан email для приглашения.');
                    this.modRequest.post(
                        this.modRequest.schemaUrl(`/employees/${result.id}/invite`),
                        { email: result.email },
                        (response) => {
                            if (response.success) {
                                this.orgChart.modules.message.success(response.message);
                            }
                        }
                    );
				}
			});
		}
	}

	moveToElement (element, ignoreFirstClick = false) {
		element.append(this.form);
		this.input.focus();

		if (this.clickOutForm){
			document.removeEventListener('click', this.clickOutForm);
		}

		this.clickOutForm =  (e) => {
			if (ignoreFirstClick) return ignoreFirstClick = false;
			if (e.target.closest('#search')) return;

            if (this.hasPendingChanges) {
                const event = new CustomEvent('search-closed');
                document.dispatchEvent(event);
                this.hasPendingChanges = false;
            }

			this.orgChart.headerActivity.append(this.form);
			document.removeEventListener('click', this.clickOutForm);
			ignoreFirstClick = true;
			this.scope = null;
		};

		document.addEventListener('click', this.clickOutForm);
	}

	moveToCard (card) {
		this.moveToElement(card, true);
	}

	setScope (value) {
		this.scope = value;
	}

	checkScope (name) {
		if (!this.scope || this.scope.length === 0) return true;

		if (Array.isArray(this.scope)) {
			return this.scope.includes(name);
		} else if (typeof this.scope === 'string') {
			return this.scope.indexOf(name) !== -1;
		}

		return false;
	}

}

class ZoomModule {
	tree = document.getElementById('cards');
	treeWrapper = document.getElementById('org-chart');

	scale = 1;
	step = 0.1;
	minScale = 0.1;
	maxScale = 3;
	move = true;

	constructor (orgChart) {
		this.orgChart = orgChart;
	}

	init () {
		this.container = this.orgChart.createElement('div', {
			parent: this.orgChart.controls,
			class: 'oc-control-item'
		});

		this.treeContent = this.treeWrapper.querySelector('.oc-wrapper');

		this.activeMouseMove();
		this.renderZoomIn();
		this.renderZoomOut();
		this.renderZoomReset();
		this.renderFullScreen();
		this.renderExitFullScreen();
		this.updateScale();
	}

	activeMouseMove () {
		this.readyMove = false;
		this.orgChart.container.addEventListener('mousedown', (e) => {
			this.readyMove = true;
			const clickX = e.pageX;
			const clickY = e.pageY;
			const dx = this.orgChart.container.scrollLeft;
			const dy = this.orgChart.container.scrollTop;
			this.orgChart.container.addEventListener('mousemove', (evt) => {
				if (!this.readyMove) return;
				document.body.style.cursor = 'grab';
				this.orgChart.container.scrollLeft = clickX - evt.clientX + dx;
				this.orgChart.container.scrollTop = clickY - evt.clientY + dy;
			});
		});
		this.orgChart.container.addEventListener('mouseup', (e) => {
			this.readyMove = false;
			document.body.style.cursor = '';
		});
	}

	renderZoomIn () {
		const zoomIn = this.orgChart.createElement('button', {
			parent: this.container,
			id: 'zoom-in',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="1.5"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>',
			onClick: () => {
				this.scale = Math.min(this.maxScale, this.scale + this.step);
				this.updateScale();
			}
		});
	}

	renderZoomOut () {
		const zoomOut = this.orgChart.createElement('button', {
			parent: this.container,
			id: 'zoom-out',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="1.5"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5 12l14 0" /></svg>',
			onClick: () => {
				this.scale = Math.max(this.minScale, this.scale - this.step);
				this.updateScale();
			}
		});
	}

	renderZoomReset () {
		const zoomReset = this.orgChart.createElement('button', {
			parent: this.container,
			id: 'zoom-reset',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 8h1v8" /><path d="M9 10v4a2 2 0 1 0 4 0v-4a2 2 0 1 0 -4 0" /><path d="M16 10v4a2 2 0 1 0 4 0v-4a2 2 0 1 0 -4 0" /></svg>',
			onClick: () => {
				this.scale = 1;
				this.updateScale();
				this.centerTree();
			}
		});
	}

	renderFullScreen () {
		this.fullScreenBtn = this.orgChart.createElement('button', {
			parent: this.container,
			id: 'fullscreen',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="1.5"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 8v-2a2 2 0 0 1 2 -2h2" /><path d="M4 16v2a2 2 0 0 0 2 2h2" /><path d="M16 4h2a2 2 0 0 1 2 2v2" /><path d="M16 20h2a2 2 0 0 0 2 -2v-2" /></svg>',
			onClick: () => {
				if (!document.fullscreenElement) {
					this.tree.requestFullscreen().catch((err) => this.orgChart.error(err));
					this.fullScreenBtn.style.display = 'none';
					this.exitFullScreenBtn.style.display = 'block';
				}
				this.container.classList.add('fullscreen-controls');
			}
		});
	}

	renderExitFullScreen () {
		this.exitFullScreenBtn = this.orgChart.createElement('button', {
			parent: this.container,
			id: 'exit-fullscreen',
			style: 'display: none',
			html: `
				<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="1.5"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-maximize-off"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 8v-2c0 -.551 .223 -1.05 .584 -1.412" /><path d="M4 16v2a2 2 0 0 0 2 2h2" /><path d="M16 4h2a2 2 0 0 1 2 2v2" /><path d="M16 20h2c.545 0 1.04 -.218 1.4 -.572" /><path d="M3 3l18 18" /></svg>
			`,
			onClick: () => {
				if (document.fullscreenElement) {
					document.exitFullscreen().catch((err) => this.orgChart.error(err));
					this.exitFullScreenBtn.style.display = 'none';
					this.fullScreenBtn.style.display = 'block';
				}
				this.container.classList.remove('fullscreen-controls');
			}
		});
	}

	centerTree () {
		const scrollWidth = this.treeWrapper.scrollWidth;
		const scrollHeight = this.treeWrapper.scrollHeight;
		this.treeWrapper.scrollLeft = (scrollWidth - this.treeWrapper.clientWidth) / 2;
		this.treeWrapper.scrollTop = (scrollHeight - this.treeWrapper.clientHeight) / 2;
	}

	updateScale () {
		this.treeContent.style.transform = `scale(${this.scale})`;
		this.treeContent.style.transformOrigin = "top left";

		const scaledWidth = this.treeContent.getBoundingClientRect().width * this.scale;
		// treeWrapper.style.width = `${scaledWidth}px`;
	}
}

class DesignModule {

	constructor (orgChart) {
		this.orgChart = orgChart;
		this.modules = {
			create: new CreateCard(this),
			swap : new SwapCards(this),
			edit: new EditCard(this),
			employees: new LoadEmployees(this),
		}
		//this.loadStyles();
        //this.loadScripts();
	}

	init () {
		this.modData = this.orgChart.modules.data;
		if (!this.orgChart.design) return;
		Object.values(this.modules).forEach(module => {
			if (module.init) module.init();
		});
		this.orgChart.modMessage = this.orgChart.modules.message;
		// this.autoSave = setInterval(() => this.saveDesign(), 60000);
	}

	destroy () {
		Object.values(this.modules).forEach(module => {
			if (module.destroy) module.destroy();
		});
		clearInterval(this.autoSave);
	}

	saveDesign () {
		if (document.visibilityState !== 'visible') return;
		this.orgChart.modules.request.send({
			action: 'design/save',
			schema: this.modData.getData()
		}, this.onAutoSaveSchema.bind(this));
	}

	onAutoSaveSchema (response) {
		if (!response.success) return;
		this.orgChart.modMessage.success(response.message);
	}

	loadStyles () {
		for (const href of [
			'/assets/components/helpdesk/js/web/x-editable/jqueryui-editable/css/jquery-ui-1.10.1.custom.css',
		]) {
			let link = document.createElement('link');
			link.rel = 'stylesheet';
			link.href = href;
			document.head.appendChild(link);
		}
	}

	loadScripts () {
		for (const src of [
			'/assets/components/helpdesk/js/web/x-editable/jqueryui-editable/js/jquery-ui-1.10.1.custom.min.js',
		]) {
			let script = document.createElement('script');
			script.src = src;
			script.async = false;
			document.body.appendChild(script);
		}
	}

}

class CreateCard {

	constructor (Design) {
		this.design = Design;
		this.orgChart = this.design.orgChart;
	}

	init () {
		this.modData = this.orgChart.modules.data;
		this.modRender = this.orgChart.modules.render;
		this.modRequest = this.orgChart.modules.request;
		this.unsetHoverCard();
		this.onMouseOver = (e) => this.handleMouseCardOver(e);
		this.onMouseLeave = (e) => this.handleMouseCardLeave(e);
		this.bindEvents();
	}

	bindEvents () {
		document.addEventListener('mouseover', this.onMouseOver);
	}

	destroy () {
		document.removeEventListener('mouseover', this.onMouseOver)
	}

	handleMouseCardOver (e) {
		if (this.hoverCard) return;
		const card = e.target.closest(`.${this.orgChart.config.cardClass}[data-type=group], .${this.orgChart.config.cardClass}[data-type=company]`);
		if (!card) return;
		this.hoverCard = card;
		card.addEventListener('mouseleave', this.onMouseLeave);
		this.renderCardActions(card);
	}

	handleMouseCardLeave () {
		if (!this.hoverCard) return;
		this.hoverCard.querySelector('.actions').remove();
		this.hoverCard.removeEventListener('mouseleave', this.onMouseLeave);
		this.unsetHoverCard();
	}

	renderCardActions (card) {
		const cardAction = this.orgChart.createElement('div', {
			parent: card,
			class: 'actions',
		});
		this.renderAddCardButton(cardAction);
	}

	renderAddCardButton (actionEl) {
		this.orgChart.createElement('span', {
			parent: actionEl,
			class: 'oc_add-card',
			title: 'Добавить подразделение',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M12 5l0 14"></path><path d="M5 12l14 0"></path></svg>',
			onClick: () => {
				this.addDepartment(actionEl);
			}
		});
	}

	addDepartment (button) {
		if (!this.modData.issetDepartments()) this.modData.data.departments = [];

		if (this.modData.countDepartments() >= this.orgChart.config.dept_count) {
			return this.orgChart.modules.message.warning('Достигнуто максимальное количество подразделений (' + this.orgChart.config.dept_count + ') на Вашем тарифе.');
		}

		const parentCard = button.closest('.' + this.orgChart.config.cardClass);

		let parentId = null;
		let color;
		if (parentCard.dataset.type === 'company') {
			color = this.getColor();
		} else {
            parentId = parentCard.dataset.id;
			const parentData = this.modData.findDepartment(parentId);
			color = parentData ? parentData.color : this.getColor();
		}

        const newDepartment = {
            parent_id: parentId,
            name: 'Новое подразделение',
            phone: '0000',
            color: color
        };

        this.modRequest.post(
            this.modRequest.schemaUrl('/departments'),
            newDepartment,
            (response) => {
                if (response.success) {
                    this.modData.addDepartment({
                        ...response.department,
                        id: response.department.id,
                    });
                    this.unsetHoverCard();
                    this.orgChart.refresh();
                    this.modRender.moveToCardById(response.department.id || newId);
                }
            }
        );
	}

	getColor () {
		const palette = this.modRender.config.palette;
		const randomIndex = Math.floor(Math.random() * palette.length);
		return palette[randomIndex];
	}

	unsetHoverCard () {
		this.hoverCard = null;
	}
}

class SwapCards {

	constructor (Design) {
		this.design = Design;
		this.orgChart = this.design.orgChart;
		this.draggedCard = null;
	}

	init () {
		this.modData = this.orgChart.modules.data;
		this.hoverCard = null;
		this.onMouseOver = (e) => this.onMouseOverCard(e);
		this.onMouseUp = (e) => this.onMouseUpCard(e);
		this.onMouseLeave = (e) => this.onMouseLeaveCard(e);
		this.onMouseMove = (e) => this.onMouseMoveCard(e);
		this.bindEvents();
	}

	bindEvents() {
		document.addEventListener('mouseover', this.onMouseOver);
		document.addEventListener('mouseup', this.onMouseUp);
		document.addEventListener('mousemove', this.onMouseMove);
	}

	destroy () {
		document.removeEventListener('mouseover', this.onMouseOver);
		document.removeEventListener('mouseup', this.onMouseUp);
		document.removeEventListener('mousemove', this.onMouseMove);
	}

	getPlaceholder () {
		this.placeholder = this.orgChart.createElement('div', {
			class: 'placeholder',
		})
		return this.placeholder;
	}

	onMouseOverCard (e) {
		if (this.hoverCard) return;
		const card = e.target.closest('.' + this.orgChart.config.cardClass);
		if (!card || card.dataset.type === 'company') return;
		this.hoverCard = card;
		card.addEventListener('mouseleave', this.onMouseLeave);
		this.swapBtn = this.orgChart.createElement('div', {
			parent: card.querySelector('.head'),
			class: 'oc-swap-card',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 8m0 2a2 2 0 0 1 2 -2h8a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-8a2 2 0 0 1 -2 -2z" /><path d="M4 4l0 .01" /><path d="M8 4l0 .01" /><path d="M12 4l0 .01" /><path d="M16 4l0 .01" /><path d="M4 8l0 .01" /><path d="M4 12l0 .01" /><path d="M4 16l0 .01" /></svg>',
		});
		this.swapBtn.addEventListener('mousedown', (e) => this.onMouseDownCard(e, card));
	}

	onMouseLeaveCard () {
		if (this.swapBtn) this.swapBtn.remove();
		this.hoverCard = null;
	}

	onMouseDownCard (e, card) {
		this.holdTimer = setTimeout(() => {
			this.container = card.closest(`.${this.orgChart.config.groupClass}`);
			if (!this.container) return;

			this.isHolding = true;
			this.draggedCard = card.parentElement === this.container ? card : card.parentElement;

			this.startX = e.clientX;

			// Вставляем placeholder вместо перетаскиваемого элемента
			this.container.insertBefore(this.getPlaceholder(), this.draggedCard.nextSibling);
			this.dragging = this.orgChart.createElement('div', {
				parent: this.placeholder,
				class: 'dragging',
			});
			this.dragging.appendChild(this.draggedCard);

			// Абсолютное позиционирование для перетаскиваемого элемента
			const rect = this.dragging.getBoundingClientRect();

			// Абсолютное позиционирование для перетаскиваемого элемента
			this.dragging.style.position = 'fixed';
			this.dragging.style.zIndex = 2;
			this.moveAt(e.pageX, rect.top);

			this.orgChart.modules.zoom.readyMove = false;
		}, 100)
	}

	moveAt (pageX, pageY = null) {
		this.dragging.style.left = pageX - this.dragging.offsetWidth / 2 + 'px';
		if (pageY) this.dragging.style.top = pageY + 'px';
	}

	onMouseMoveCard (e) {
		if (!this.draggedCard) return;

		this.moveAt(e.pageX);

		// Определяем элемент, над которым находится курсор
		const prevElem = this.placeholder.previousElementSibling;
		const nextElem = this.placeholder.nextElementSibling;

		// Проверяем, нужно ли переместить placeholder вверх или вниз
		const mouseX = e.clientX;

		if (prevElem && mouseX < prevElem.getBoundingClientRect().right) {
			this.container.insertBefore(this.placeholder, prevElem);
		} else if (nextElem && mouseX > nextElem.getBoundingClientRect().left) {
			this.container.insertBefore(this.placeholder, nextElem.nextElementSibling);
		}
	}

	onMouseUpCard (e) {
		clearTimeout(this.holdTimer);
		if (!this.draggedCard) return;

		// Вставляем перетаскиваемый элемент на место placeholder
		this.container.insertBefore(this.draggedCard, this.placeholder);

		this.placeholder.remove();
		this.draggedCard = null;
		this.isHolding = false;

		this.onOrderChange();
	}

	onOrderChange() {
        const container = this.container;

        let entityType = null;
        if (container.dataset.type === 'users') {
            entityType = 'user';
        } else if (parentGroup?.dataset.type === 'vacancies') {
            entityType = 'vacancy';
        } else {
            entityType = 'group';
        }


        const config = this.orgChart.modules.design.modules.edit.cardTypeConfig[entityType];
        if (!config?.actions?.order?.endpoint) return;

        const order = [...container.querySelectorAll(
            `:scope > .${this.orgChart.config.cardClass}`
        )].map((el, index) => ({
            id: el.dataset.id,
            order: index
        }));

        if (order.length === 0) return;

        this.orgChart.modules.request.post(
            this.orgChart.modules.request.schemaUrl(config.actions.order.endpoint),
            { order },
            (response) => {
                if (response.success) {
                    order.forEach(item => {
                        const entity = entityType === 'user'
                            ? this.modData.findEmployee(item.id)
                            : this.modData.findDepartment(item.id);
                        if (entity) entity.order = item.order;
                    });
                    this.orgChart.modules.connection.init();
                }
            }
        );
	}
}

class LoadEmployees {

	constructor (Design) {
		this.design = Design;
		this.orgChart = this.design.orgChart;
        document.addEventListener('search-closed', this.onSearchClosed.bind(this));
	}

	init () {
		this.modData = this.orgChart.modules.data;
        this.modRequest = this.orgChart.modules.request;
		this.modRender = this.orgChart.modules.render;
		this.modSearch = this.orgChart.modules.search;
		this.orgChart.modMessage = this.orgChart.modules.message;
		this.renderUploadButton();
		this.renderFreeButton();
	}

	renderUploadButton () {
		this.btnLoadEmployees = this.orgChart.createElement('div', {
			class: 'oc-upload-employees',
			html: `
				<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 3v4a1 1 0 0 0 1 1h4" /><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z" /><path d="M12 11v6" /><path d="M9.5 13.5l2.5 -2.5l2.5 2.5" /></svg>
				<div class="oc-employees-count">${this.modData.countEmployees()}</div>
			`,
			onClick: () => this.onClickUpload()
		});

		this.inpLoadEmployees = this.orgChart.createElement('input', {
			parent: this.btnLoadEmployees,
			type: 'file',
            accept: '.xlsx,.xls,.csv',
			onChange: (e) => {
				const file = e.target.files[0];
				if (!file) return;

				const formData = new FormData();
				formData.append('file', file);
                formData.append('type', 'excel');

                this.modRequest.post(
                    this.modRequest.schemaUrl('/employees/import'),
                    formData,
                    (response) => {
                        if (response.success) {
                            this.modData.setEmployees(response.employees);
                            this.orgChart.refresh();
                            this.btnLoadEmployees.querySelector('.oc-employees-count').innerHTML = response.employees.length;
                        }
                    }
                );
			}
		});

		this.orgChart.headerActivity.prepend(this.btnLoadEmployees);
	}

	onClickUpload () {
		this.inpLoadEmployees.value = '';
		this.inpLoadEmployees.click();
	}

	renderFreeButton () {
		this.btnFreeEmployees = this.orgChart.createElement('div', {
			class: 'oc-free-employees',
			html: `
				<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0" /><path d="M6 21v-2a4 4 0 0 1 4 -4h3.5" /><path d="M22 22l-5 -5" /><path d="M17 22l5 -5" /></svg>
				<div class="oc-employees-count">${this.modData.countFreeEmployees()}</div>
			`,
			onClick: () => {
				const output = this.orgChart.createElement('div', {
					parent: this.btnFreeEmployees,
					class: 'output'
				});
				const results = this.modData.freeEmployees();
				results.forEach(result => {
					this.orgChart.createElement('div', {
						parent: output,
						class: 'result',
						html: result.name
					});
				});

				const handleClickOutside = (event) => {
					if (!output.contains(event.target)) {
						output.remove();
						document.removeEventListener('click', handleClickOutside);
					}
				};

				setTimeout(() => {
					document.addEventListener('click', handleClickOutside);
				}, 0);
			}
		});

		this.orgChart.headerActivity.prepend(this.btnFreeEmployees);
	}

	addEmployer (e, department) {
		this.department = department;
		this.modSearch.assignMode = 'employee';
        this.pendingChanges = [];
		this.modSearch.moveToCard(e.target.closest('.' + this.orgChart.config.cardClass));
	}

	setEmployer (e, employee) {
		if (!this.department) return this.orgChart.modMessage.error('Не выбрано подразделение для привязки.');

        const isAttached = employee.parentId === this.department.id;
        const index = this.pendingChanges.findIndex(emp => emp.id === employee.id);

        if (!isAttached) {
            employee.color = this.department.color;
            employee.parentId = this.department.id;

            if (index === -1) this.pendingChanges.push(employee);

            e.target.classList.add('active');
            e.target.parentNode.querySelector('.oc_search_result_img').style =
                'border-color: #' + this.department.color;
        } else {
            employee.color = null;
            employee.parentId = null;

            if (index !== -1){
                this.pendingChanges.splice(index, 1);
            } else {
                this.pendingChanges.push(employee);
            }

            e.target.classList.remove('active');
            e.target.parentNode.querySelector('.oc_search_result_img').style = '';
        }

        this.modSearch.hasPendingChanges = true;
	}

    onSearchClosed() {
        if (this.pendingChanges.length > 0 && this.department) {
            const changes = this.pendingChanges.map(emp => ({
                type: 'employee',
                id: emp.id,
                field: 'department_id',
                value: emp.parentId
            }));

            this.orgChart.modules.request.post(
                this.modRequest.schemaUrl('/bulk'),
                { changes },
                (response) => {
                    if (response.success) {
                        this.pendingChanges.forEach(emp => {
                            emp.department_id = this.department.id;
                            emp.color = this.department.color;
                        });
                        this.orgChart.refresh();
                    }
                }
            );
        }

        this.pendingChanges = [];
        this.department = null;
    }

}

class EditCard {

    cardTypeConfig = {
        company: {
            endpoint: '/organization/field',
            actions: {
                color: {},
                manager: { field: 'manager_id' },
                director: { endpoint: '/organization/director' },
            }
        },
        group: {
            endpoint: '/departments/{id}/field',
            actions: {
                color: {},
                manager: {field: 'manager_id'},
                vacancy: {endpoint: '/vacancies'},
                parent: {field: 'parent_id'},
                remove: {endpoint: '/departments/{id}'},
                order: {endpoint: '/departments/order'}
            }
        },
        user: {
            endpoint: '/employees/{id}/field',
            actions: {
                color: {},
                order: { endpoint: '/employees/order' }
            }
        },
        vacancy: {
            endpoint: '/vacancies/{id}/field',
            actions: {
                color: {},
                remove: { endpoint: '/vacancies/{id}' }
            }
        }
    };

	constructor (Design) {
		this.design = Design;
		this.orgChart = this.design.orgChart;
		this.editFields = [
			{key: 'name', element: '.oc-department-name,.oc-employee-name,.oc-vacancy-name'},
			{key: 'phone', element: '.oc-department-phone,.oc-employee-phone'},
			{key: 'mobile', element: '.oc-employee-mobile'},
			{key: 'address', element: '.geo'},
			{key: 'email', element: '.oc-employee-email'},
			{key: 'position', element: '.oc-employee-position'},
		];
	}

	init () {
		this.modData = this.orgChart.modules.data;
		this.modRender = this.orgChart.modules.render;
		this.modSearch = this.orgChart.modules.search;
		this.modRequest = this.orgChart.modules.request;
		this.hoverCard = null;
		this.editMode = false;
		this.onMouseOver = (e) => this.onMouseOverCard(e);
		this.bindEvents();
	}

	bindEvents() {
		document.addEventListener('mouseover', this.onMouseOver);
	}

	destroy () {
		document.removeEventListener('mouseover', this.onMouseOver);
	}

    isActionAllowed(action) {
        return !!this.cardTypeConfig[this.cardType]?.actions[action];
    }

    getActionConfig(action) {
        return this.cardTypeConfig[this.cardType]?.actions[action];
    }

    getEndpointForAction(action) {
        const config = this.getActionConfig(action);
        if (!config) return null;

        if (config.endpoint) {
            return config.endpoint.replace('{id}', this.object.id);
        }

        const typeConfig = this.cardTypeConfig[this.cardType];
        if (!typeConfig?.endpoint) return null;

        return typeConfig.endpoint.replace('{id}', this.object.id);
    }

	onMouseOverCard (e) {
		if (this.hoverCard) return;
		const card = e.target.closest('.' + this.orgChart.config.cardClass);
		if (!card) return;
		this.hoverCard = card;
		this.cardType = card.dataset.type;
		switch (this.cardType) {
			case 'company':
				this.object = this.modData.getOrganization();
				break;
			case 'user':
				this.object = this.modData.findEmployee(this.hoverCard.dataset.id);
				break;
			case 'vacancy':
				this.object = this.modData.findVacancy(this.hoverCard.dataset.id);
				break;
			default:
				this.object = this.modData.findDepartment(this.hoverCard.dataset.id);
		}
		if (!this.object) return;
		card.addEventListener('mouseleave', (e) => this.onMouseLeaveCard(e));
		this.editBtn = this.orgChart.createElement('div', {
			parent: card.querySelector('.head'),
			class: 'oc-settings-card',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" /><path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" /></svg>',
			onClick: () => this.onClickSettings()
		});

		if (card.querySelector('.photo .inner') !== null) {
			this.uploadPhotoBtn = this.orgChart.createElement('div', {
				parent: card.querySelector('.photo .inner'),
				class: 'oc-employee-photo-upload',
				html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M5 7h1a2 2 0 0 0 2 -2a1 1 0 0 1 1 -1h6a1 1 0 0 1 1 1a2 2 0 0 0 2 2h1a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-9a2 2 0 0 1 2 -2"></path><path d="M9 13a3 3 0 1 0 6 0a3 3 0 0 0 -6 0"></path></svg>',
				onClick: (e) => this.uploadPhoto(e)
			});
		}
		this.renderEditInfo();
	}

	onMouseLeaveCard (e) {
		if (this.uploadPhotoBtn) this.uploadPhotoBtn.remove();
		if (this.editBtn) this.editBtn.remove();
		if (this.hoverCard) {
			this.hoverCard.querySelectorAll('.iedit').forEach(el => {
				if (this.iEditElement && el === this.iEditElement) return;
				// el.parentNode.innerHTML = (el.innerHTML === 'Пусто') ? '' : el.innerHTML;
			});
			this.hoverCard = null;
		}
		this.uploadPhotoBtn = null;
		this.editCard = null;
	}

	onClickSettings () {
		if (this.contextMenu) this.contextMenu.remove();
		this.contextMenu = this.orgChart.createElement('div', {
			parent: this.hoverCard,
			html: `<p class="oc-settings-title">Настройки</p>`,
			class: 'oc-settings-menu',
		});
		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			html: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18 6l-12 12" /><path d="M6 6l12 12" /></svg>`,
			class: 'oc-settings-close',
			onClick: () => {
				this.contextMenu.remove();
			}
		});
		this.renderChangeColor();
		this.renderSetManager();
		this.renderSetDirector();
		this.renderAddVacany();
		this.renderChangeParent();
		this.renderRemove();
	}

    updateField(action, value, callback) {
        const endpoint = this.getEndpointForAction(action);
        if (!endpoint) return;

        const config = this.getActionConfig(action);
        const field = config.field || action;
        const data = { field, value };

        this.modRequest.put(
            this.modRequest.schemaUrl(endpoint),
            data,
            (response) => {
                if (callback) callback(response);
                if (response.success && field) {
                    this.object[field] = value;
                }
            }
        );
    }

	renderEditInfo () {
        if (!this.object) return;

		for (const field of this.editFields) {
			const editElement = this.hoverCard.querySelector(field.element);
			if (!editElement || (this.iEditElement && this.iEditElement.parentNode === editElement)) continue;

            const currentValue = editElement.textContent;

			editElement.textContent = '';
			const iedit = this.orgChart.createElement('span', {
				parent: editElement,
				class: 'iedit',
				html: currentValue || '',
			});

			new InlineEditor(iedit, {
				on: {
					beforeEdit: (element, oldValue) => {
						this.iEditElement = element;
						this.iEditKey = field.key;
						this.iEditValue = oldValue;
                        this.editingObject = this.object;
                        this.editingCardType = this.cardTypeConfig[this.cardType];
					},
					input: (element, newValue, oldValue) => {
						this.iEditValue = newValue;
					},
					change: (element, newValue, oldValue) => {
                        let endpoint = this.editingCardType.endpoint;
                        if (endpoint && endpoint.includes('{id}')) {
                            endpoint = endpoint.replace('{id}', this.editingObject.id);
                        }

                        this.modRequest.put(
                            this.modRequest.schemaUrl(endpoint),
                            { field: field.key, value: newValue },
                            (response) => {
                                if (response.success) {
                                    this.editingObject[field.key] = newValue;
                                    this.editingObject = null;
                                    this.editingCardType = null;
                                }
                            }
                        );
						this.iEditElement = null;
					}
				}
			});
		}

	}

	renderSaveInfo () {
		this.saveLink = this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			style: 'display: ' + (this.editMode ? '' : 'none'),
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M6 4h10l4 4v10a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2" /><path d="M12 14m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M14 4l0 4l-6 0l0 -4" /></svg>Сохранить',
			onClick: () => {
				this.editLink.style.display = '';
				this.saveLink.style.display = 'none';
				this.editMode = false;
				for (const field of this.editFields) {
					const editElement = this.editCard.querySelector(field.element);
					if (!editElement) continue;
					const span = editElement.querySelector('span');
					if (span) {
						const text = span.textContent === 'Empty' ? '' : span.textContent;
						editElement.textContent = text;
						this.editObject[field.key] = text;
					}
				}
			}
		});
	}

	renderSetManager () {
        if (!this.isActionAllowed('manager')) return;

		let manager = null;
		if (this.object.managerId) {
			manager = this.modData.findEmployee(this.object.managerId);
		}

		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M19.03 17.818a3 3 0 0 0 1.97 -2.818v-8a3 3 0 0 0 -3 -3h-12a3 3 0 0 0 -3 3v8c0 1.317 .85 2.436 2.03 2.84" /><path d="M10 14a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M8 21a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2" /></svg>Указать руководителя' + (manager ? `<p class="oc-setting-manager">${manager.name}</p>` : ''),
			onClick: (e) => {
				this.modSearch.assignMode = 'manager';
				this.modSearch.checkValue = this.object.managerId;
				this.modSearch.moveToCard(e.target.closest('.' + this.orgChart.config.cardClass));
			}
		});
	}

	renderSetDirector () {
		if (this.cardType !== 'company') return;
		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M13.163 2.168l8.021 5.828c.694 .504 .984 1.397 .719 2.212l-3.064 9.43a1.978 1.978 0 0 1 -1.881 1.367h-9.916a1.978 1.978 0 0 1 -1.881 -1.367l-3.064 -9.43a1.978 1.978 0 0 1 .719 -2.212l8.021 -5.828a1.978 1.978 0 0 1 2.326 0z" /><path d="M12 13a3 3 0 1 0 0 -6a3 3 0 0 0 0 6z" /><path d="M6 20.703v-.703a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v.707" /></svg>Добавить учредителя',
			onClick: (e) => {
				this.modSearch.assignMode = 'director';
				this.modSearch.checkValue = this.object.parentId;
				this.modSearch.moveToCard(e.target.closest('.' + this.orgChart.config.cardClass));
			}
		});
	}

	renderAddVacany () {
        if (!this.isActionAllowed('vacancy')) return;

		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h5.697" /><path d="M18 12v-5a2 2 0 0 0 -2 -2h-2" /><path d="M8 5a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2" /><path d="M8 11h4" /><path d="M8 15h3" /><path d="M14 17.5a2.5 2.5 0 1 0 5 0a2.5 2.5 0 1 0 -5 0" /><path d="M18.5 19.5l2.5 2.5" /></svg>Новая вакансия',
			onClick: (e) => {
                const newVacancy = {
                    name: 'Новая вакансия',
                    color: this.object.color,
                    department_id: this.object.id
                };

                const endpoint = '/vacancies';

                this.modRequest.post(
                    this.modRequest.schemaUrl(endpoint),
                    newVacancy,
                    (response) => {
                        if (response.success && response.vacancy) {
                            if (!this.modData.issetVacancies()) {
                                this.modData.data.vacancies = [];
                            }

                            this.modData.addVacancy(response.vacancy);

                            const groupsContainer = this.modRender.renderGroups(this.hoverCard.parentNode);
                            const groupContainer = this.modRender.renderGroup(groupsContainer, 'vacancies');
                            const card = this.modRender.renderVacancy(
                                this.modData.findVacancy(response.vacancy.id),
                                groupContainer
                            );

                            this.modRender.moveToCard(card);
                        }
                    }
                );
			}
		});
	}

	renderChangeParent () {
		if (this.cardType !== 'group') return;
		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M5.931 6.936l1.275 4.249m5.607 5.609l4.251 1.275" /><path d="M11.683 12.317l5.759 -5.759" /><path d="M5.5 5.5m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0" /><path d="M18.5 5.5m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0" /><path d="M18.5 18.5m-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0 -3 0" /><path d="M8.5 15.5m-4.5 0a4.5 4.5 0 1 0 9 0a4.5 4.5 0 1 0 -9 0" /></svg>Изменить привязку',
			onClick: (e) => {
				this.modSearch.setScope('departments');
				this.modSearch.assignMode = 'department';
				this.modSearch.moveToCard(e.target.closest('.' + this.orgChart.config.cardClass));
			}
		});
	}

	setManager (e, manager) {
		if (!this.object) return this.orgChart.modMessage.error('Не выбрано подразделение для привязки.');

		const bound = manager.id === this.object.managerId;
        const newManagerId = bound ? null : manager.id;

        this.updateField('manager', newManagerId);

        e.target.classList.toggle('active');
        e.target.parentNode.querySelector('.oc_search_result_img').style =
            !bound ? 'border-color: #' + this.object.color : '';

        this.object.managerId = newManagerId;
        if (!bound) {
            manager.color = this.object.color;
        }
	}

	setDirector (e, director) {
		const isNew = director.type !== 'investor';
        const newType = isNew ? 'investor' : null;
        const newColor = isNew ? this.modRender.config.investorColor : null;

        const changes = [
            {
                type: 'employee',
                id: director.id,
                field: 'type',
                value: newType
            },
            {
                type: 'employee',
                id: director.id,
                field: 'color',
                value: newColor
            }
        ];

        this.modRequest.post(
            this.modRequest.schemaUrl(`/bulk`),
            { changes },
            (response) => {
                if (response.success) {
                    director.type = newType;
                    director.color = newColor;

                    e.target.classList.toggle('active');
                    e.target.parentNode.querySelector('.oc_search_result_img').style =
                        isNew ? 'border-color: #' + newColor : '';
                }
            }
        );
	}

	changeParent (e, department) {
		this.object.parentId = department.id;
	}

	renderChangeColor () {
        if (!this.isActionAllowed('color')) return;

		const colorSetting = this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-item',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round" ><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 21a9 9 0 0 1 0 -18c4.97 0 9 3.582 9 8c0 1.06 -.474 2.078 -1.318 2.828c-.844 .75 -1.989 1.172 -3.182 1.172h-2.5a2 2 0 0 0 -1 3.75a1.3 1.3 0 0 1 -1 2.25" /><path d="M8.5 10.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0" /><path d="M12.5 7.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0" /><path d="M16.5 10.5m-1 0a1 1 0 1 0 2 0a1 1 0 1 0 -2 0" /></svg>Изменить цвет'
		});

		const palette = this.orgChart.createElement('div', {
			parent: colorSetting,
			class: 'oc-setting-palette',
		});

		for (const color of this.modRender.config.palette) {
			this.orgChart.createElement('span', {
				parent: palette,
				style: 'background-color: #' + color,
                onClick: () => {
                    if (this.cardType === 'group') {
                        const employees = this.modData.filterEmployees({
                            customFilter: emp => emp.parentId === this.object.id || emp.id === this.object.managerId
                        });
                        if (employees.length) {
                            const changes = [
                                {
                                    type: 'department',
                                    id: this.object.id,
                                    field: 'color',
                                    value: color
                                },
                                ...employees.map(emp => ({
                                    type: 'employee',
                                    id: emp.id,
                                    field: 'color',
                                    value: color
                                }))
                            ];

                            return this.orgChart.modules.request.post(
                                this.modRequest.schemaUrl('/bulk'),
                                { changes },
                                (response) => {
                                    if (response.success) {
                                        this.object.color = color;
                                        this.hoverCard.style = '--card-color: #' + color;
                                        employees.forEach(emp => emp.color = color);
                                    }
                                }
                            );
                        }
                    }
                    this.updateField('color', color);
                    this.object.color = color;
                    this.hoverCard.style = '--card-color: #' + color;
                }
			});
		}
	}

	renderRemove () {
        if (!this.isActionAllowed('remove')) return;

		const currentObject = this.object;

		this.orgChart.createElement('div', {
			parent: this.contextMenu,
			class: 'oc-settings-remove',
			html: '<svg  xmlns="http://www.w3.org/2000/svg"  width="24"  height="24"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7h16" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /><path stroke="red" d="M10 12l4 4m0 -4l-4 4" /></svg>',
			onClick: (e) => {
                const endpoint = this.getEndpointForAction('remove');
                if (!endpoint) return;

                this.modRequest.delete(
                    this.modRequest.schemaUrl(endpoint),
                    (response) => {
                        if (response.success) {
                            this.modData.removeById(currentObject.id);
                            this.orgChart.refresh();
                        }
                    }
                );
			}
		});
	}

	uploadCompanyLogo (e) {
		if (!this.inpUploadLogo) {
			this.inpUploadLogo = this.orgChart.createElement('input', {
				parent: e.target.closest('.oc-company-logo'),
				type: 'file',
                accept: 'image/*',
				onChange: (e) => {
					const file = e.target.files[0];
					if (!file) return;

					const formData = new FormData();
					formData.append('logo', file);

					this.modRequest.post(
                        this.modRequest.schemaUrl('/organization/logo'),
                        formData,
                        (response) => {
                            if (response.success) {
                                this.modData.getOrganization().logo = response.logo;
                                this.modRender.renderOrganizationLogo();
                            }
                        }
                    );
				}
			});
		}
		this.inpUploadLogo.value = '';
		this.inpUploadLogo.click();
	}

	uploadPhoto (e) {
		if (!this.inpUploadPhoto) {
			this.inpUploadPhoto = this.orgChart.createElement('input', {
				parent: e.target.closest('.oc-employee-photo-upload'),
				type: 'file',
                accept: 'image/*',
				onChange: (e) => {
					const file = e.target.files[0];
					if (!file) return;

					const formData = new FormData();
                    formData.append('photo', file);

                    this.modRequest.post(
                        this.modRequest.schemaUrl(`/employees/${this.object.id}/photo`),
                        formData,
                        (response) => {
                            if (response.success) {
                                this.object.photo = response.photo;
                                const card = document.querySelector(`.${this.orgChart.config.cardClass}[data-id="${this.object.id}"]`);
                                if (card) {
                                    const img = card.querySelector('.photo img');
                                    if (img) img.src = response.photo + '?v=' + Date.now();
                                }
                            }
                        }
                    );
				}
			});
		}
		this.inpUploadPhoto.value = '';
		this.inpUploadPhoto.click();
	}

}

class RequestModule {

	constructor (orgChart) {
		this.orgChart = orgChart;
		this.baseUrl = '/api';
		this.method = 'POST';
		this.headers = {};
        this.headers = {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        };
	}

    getSchemaId() {
        return this.orgChart.modules.data.getSchemaId();
    }

    schemaUrl(path = '') {
        return `/schemas/${this.getSchemaId()}${path}`;
    }

    get(endpoint, params = {}, callback = null) {
        const url = new URL(this.baseUrl + endpoint, window.location.origin);
        Object.keys(params).forEach(key =>
            url.searchParams.append(key, params[key])
        );

        return this.send(url.toString(), {
            method: 'GET'
        }, callback);
    }

    post(endpoint, data = {}, callback = null) {
        return this.send(this.baseUrl + endpoint, {
            method: 'POST',
            body: data instanceof FormData ? data : JSON.stringify(data),
            headers: data instanceof FormData ? {} : { 'Content-Type': 'application/json' }
        }, callback);
    }

    put(endpoint, data = {}, callback = null) {
        return this.send(this.baseUrl + endpoint, {
            method: 'PUT',
            body: JSON.stringify(data),
            headers: { 'Content-Type': 'application/json' }
        }, callback);
    }

    delete(endpoint, callback = null) {
        return this.send(this.baseUrl + endpoint, {
            method: 'DELETE'
        }, callback);
    }

    // Основной метод отправки
    send(url, options = {}, callback = null) {
        const headers = { ...this.headers, ...options.headers };

        fetch(url, {
            ...options,
            headers,
            credentials: 'same-origin'
        })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw err; });
                }
                return response.json();
            })
            .then(resp => {
                if (resp.schema) {
                    this.orgChart.modules.data.setData(resp.schema);
                }

                if (resp.message) {
                    this.orgChart.modules.message.success(resp.message);
                }

                if (callback) callback(resp);
            })
            .catch(error => {
                console.error('Request error:', error);
                if (error.message) {
                    this.orgChart.modules.message.error(error.message);
                }
                if (callback) callback({ success: false, error: error.message });
            });

        return this;
    }

}

class MessageModule {
	container = null;
	id = 'oc_message';

	constructor (orgChart) {
		this.orgChart = orgChart;
	}

	init () {
		if (this.container) return;
		this.container = this.orgChart.createElement('div', {
			parent: document.querySelector('body'),
			id: this.id
		});
	}

	destroy () {
		if (!this.container) return;
		this.container.remove();
		this.container = null;
	}

	create (text, type = 'success', autoclose = null) {
		let item = this.orgChart.createElement('div', {
			parent: this.container,
			class: 'oc_message ' + type,
			html: text
		});
		this.orgChart.createElement('div', {
			parent: item,
			class: 'oc_message_close',
			html: '<svg xmlns="http://www.w3.org/2000/svg" version="1" viewBox="0 0 24 24"><path d="M13 12l5-5-1-1-5 5-5-5-1 1 5 5-5 5 1 1 5-5 5 5 1-1z"></path></svg>',
			onClick: () => item.remove()
		});
		if (autoclose) setTimeout(function () {
			item.remove();
		} , autoclose);
	}

	success (message) {
		this.create(message, 'success', 5000);
	}

	error (message) {
		this.create(message, 'error');
	}

	warning (message) {
		this.create(message, 'warning', 5000);
	}
}

class InlineEditor {
	constructor(selector, options = {}) {
		this.selector = selector;
		this.options = {
			inputClass: 'inline-editor-input',
			autoSave: true,
			saveOnEnter: true,
			cancelOnEscape: true,
			...options
		};

		this.elements = [];
		this.isEditing = false;
		this.currentEdit = null;
		this.emptyValue = 'Пусто';

		this.init();
	}

	static init(selector, options = {}) {
		return new InlineEditor(selector, options);
	}

	init() {
		this.elements = typeof this.selector === 'object' ? [this.selector] : document.querySelectorAll(this.selector);

		this.elements.forEach(element => {
			this.setupElement(element);
		});

		// Вызываем событие init если есть
		if (this.options.on && this.options.on.init) {
			this.options.on.init.call(this, this);
		}
	}

	setupElement(element) {
		element._inlineEditor = {
			originalValue: this.getValue(element),
			isEditable: true
		};

		if (element.classList.contains('inline-editable')) return;
		element.classList.add('inline-editable');

		element.addEventListener('click', (e) => {
			e.preventDefault();
			e.stopPropagation();
			if (!this.isEditing && element._inlineEditor.isEditable) {
				this.startEditing(element);
			}
		});
	}

	startEditing(element) {
		if (this.isEditing) return;

		this.isEditing = true;
		this.currentEdit = {
			element: element,
			originalValue: this.getValue(element),
			originalDisplay: element.style.display || ''
		};

		if (this.options.on && this.options.on.beforeEdit) {
			this.options.on.beforeEdit.call(this, element, this.currentEdit.originalValue);
		}

		const input = this.createInput(element);
		this.replaceWithInput(element, input);

		input.focus();

		this.bindInputEvents(input, element);
	}

	createInput(element) {
		const input = document.createElement('input');
		input.type = 'text';
		input.value = this.currentEdit.originalValue;
		input.className = this.options.inputClass;

		this.copyStyles(element, input);

		return input;
	}

	copyStyles(source, target) {
		const style = window.getComputedStyle(source);
		const sourceContainer = source.parentNode;
		const styleContainer = window.getComputedStyle(sourceContainer);

		target.style.fontSize = style.fontSize;
		target.style.fontWeight = style.fontWeight;
		target.style.color = style.color;
		target.style.textAlign = style.textAlign;
		target.style.lineHeight = style.lineHeight;
		target.style.letterSpacing = style.letterSpacing;
		target.style.fontFamily = style.fontFamily;
		target.style.width = sourceContainer.offsetWidth - parseFloat(styleContainer.paddingLeft) - parseFloat(styleContainer.paddingRight) + 'px';
	}

	replaceWithInput(element, input) {
		element.style.display = 'none';
		element._inlineEditor.currentInput = input;
		element.parentNode.insertBefore(input, element);
	}

	bindInputEvents(input, element) {
		const finishEdit = (save = true) => {
			const newValue = input.value.trim();

			input.remove();

			element.style.display = this.currentEdit.originalDisplay;

			delete element._inlineEditor.currentInput;

			this.isEditing = false;

			if (save && this.options.autoSave) {
				this.saveEdit(element, newValue);
			} else if (!save && this.options.on && this.options.on.cancel) {
				this.options.on.cancel.call(this, element, this.currentEdit.originalValue);
			}

			this.currentEdit = null;
		};

		input.addEventListener('input', (e) => {
			const newValue = e.target.value;
			this.currentEdit.currentValue = newValue;

			if (this.options.on && this.options.on.input) {
				this.options.on.input.call(this, element, newValue, this.currentEdit.originalValue);
			}
		});

		if (this.options.saveOnEnter) {
			input.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') {
					finishEdit(true);
				}
			});
		}

		if (this.options.cancelOnEscape) {
			input.addEventListener('keydown', (e) => {
				if (e.key === 'Escape') {
					finishEdit(false);
				}
			});
		}

		input.addEventListener('blur', () => {
			setTimeout(() => {
				if (this.options.autoSave) {
					finishEdit(true);
				} else {
					finishEdit(false);
				}
			}, 10);
		});
	}

	saveEdit(element, newValue) {
		const oldValue = this.currentEdit.originalValue;

		if (newValue !== oldValue) {
			this.setValue(element, newValue);
			element._inlineEditor.originalValue = newValue;

			if (this.options.on && this.options.on.change) {
				this.options.on.change.call(this, element, newValue, oldValue);
			}
		}

		if (this.options.on && this.options.on.afterEdit) {
			this.options.on.afterEdit.call(this, element, newValue, oldValue);
		}
	}

	getValue(element) {
		if (element.hasAttribute('contenteditable')) {
			return element.textContent;
		} else if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA' || element.tagName === 'SELECT') {
			return element.value;
		} else {
			return element.textContent;
		}
	}

	setValue(element, value) {
		if (element.hasAttribute('contenteditable')) {
			element.textContent = value;
		} else if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA' || element.tagName === 'SELECT') {
			element.value = value;
		} else {
			element.textContent = value;
		}
	}

	update() {
		this.destroy();
		this.init();
	}

	destroy() {
		// Восстанавливаем все элементы перед уничтожением
		this.elements.forEach(element => {
			if (element._inlineEditor) {
				// Восстанавливаем display если элемент скрыт
				if (element.style.display === 'none') {
					element.style.display = element._inlineEditor.originalDisplay || '';
				}

				// Удаляем input если он есть
				if (element._inlineEditor.currentInput) {
					element._inlineEditor.currentInput.remove();
				}

				element.style.cursor = '';
				element.classList.remove('inline-editable');

				const newElement = element.cloneNode(true);
				element.parentNode.replaceChild(newElement, element);

				delete element._inlineEditor;
			}
		});

		this.elements = [];
		this.isEditing = false;
		this.currentEdit = null;
	}

	addElement(newElement) {
		if (typeof newElement === 'string') {
			const elements = document.querySelectorAll(newElement);
			elements.forEach(el => this.setupElement(el));
			this.elements = document.querySelectorAll(this.selector);
		} else if (newElement instanceof Element) {
			this.setupElement(newElement);
			this.elements = document.querySelectorAll(this.selector);
		}
	}

	edit(element) {
		const target = typeof element === 'string'
			? document.querySelector(element)
			: element;

		if (target && this.elements.includes(target)) {
			this.startEditing(target);
		}
	}

	cancelEdit() {
		if (this.isEditing && this.currentEdit) {
			const element = this.currentEdit.element;
			const input = element._inlineEditor.currentInput;

			if (input) {
				input.remove();
				element.style.display = this.currentEdit.originalDisplay;
				delete element._inlineEditor.currentInput;

				if (this.options.on && this.options.on.cancel) {
					this.options.on.cancel.call(this, element, this.currentEdit.originalValue);
				}
			}

			this.isEditing = false;
			this.currentEdit = null;
		}
	}
}

class PopupModule {

	constructor (config = {}) {
		this.config = {
			popupId: config.popupId || 'oc_popup',
			windowId: config.windowId || 'oc_popup_content',
			closeOnOutsideClick: config.closeOnOutsideClick !== false,
			closeOnEscape: config.closeOnEscape !== false,
			closeButton: config.closeButton !== false,
			closeButtonHtml: config.closeButtonHtml || '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"></path><path d="M18 6l-12 12"></path><path d="M6 6l12 12"></path></svg>',
			animationDuration: config.animationDuration || 300,
			onClose: config.onClose || null,
			onOpen: config.onOpen || null
		};

		this.popup = null;
		this.content = null;
		this.isOpen = false;
        this.settings = null;
	}

	create(content, options = {}) {
		this.close();

		this.settings = {...this.config, ...options};

		this.popup = document.createElement('div');
		this.popup.id = this.settings.popupId;
		this.popup.className = 'popup-overlay';
		this.popup.style.display = 'none';
		this.popup.style.opacity = '0';

		this.content = document.createElement('div');
		this.content.id = this.settings.windowId;
		this.content.className = 'popup-window';
		this.popup.appendChild(this.content);

		if (typeof content === 'string') {
			this.content.innerHTML = content;
		} else if (content instanceof HTMLElement) {
			this.content.innerHTML = '';
			this.content.appendChild(content);
		} else {
			this.content.innerHTML = '<p>Неверное содержимое</p>';
		}

		if (this.settings.closeButton) {
			const closeBtn = document.createElement('div');
			closeBtn.className = 'popup-close';
			closeBtn.innerHTML = this.settings.closeButtonHtml;
			closeBtn.addEventListener('click', (e) => {
				e.stopPropagation();
				this.close();
			});
			this.content.appendChild(closeBtn);
		}

		document.body.appendChild(this.popup);

		this.showPopup(this.settings.animationDuration);
		this.isOpen = true;

		if (this.settings.closeOnOutsideClick) {
			this.popup.addEventListener('mousedown', (e) => {
				this.handleOutsideClick(e, this.settings);
			});
			this.popup.addEventListener('touchstart', (e) => {
				this.handleOutsideClick(e, this.settings);
			});
		}

		if (this.settings.closeOnEscape) {
			document.addEventListener('keydown', this.handleKeydown);
		}

		document.body.classList.add('popup-open');

		if (typeof this.settings.onOpen === 'function') {
            this.settings.onOpen(this);
		}

		return this;
	}

	showPopup(duration) {
		this.popup.style.display = 'flex';

		// Анимация появления
		requestAnimationFrame(() => {
			this.popup.style.transition = `opacity ${duration}ms ease`;
			this.popup.style.opacity = '1';
		});
	}

	handleKeydown(e) {
		if (e.key === 'Escape' || e.keyCode === 27) {
			this.close();
		}
	}

	handleOutsideClick(e) {
		if (e.target === this.popup || e.target.classList.contains('popup-overlay')) {
			this.close();
			return;
		}

		if (!this.content.contains(e.target) ||
			e.target.classList.contains('popup-close') ||
			e.target.closest('.popup-close')) {
			this.close();
		}
	}

	close() {
		if (!this.popup || !this.isOpen) return;

		this.popup.style.opacity = '0';

		setTimeout(() => {
			this.popup.parentNode.removeChild(this.popup);
			this.popup = null;
			this.content = null;
			this.isOpen = false;

			document.removeEventListener('keydown', this.handleKeydown);

			document.body.classList.remove('popup-open');

			if (typeof this.settings.onClose === 'function') {
                this.settings.onClose();
			}
		}, this.settings.animationDuration);
	}

	update(content) {
		if (!this.content || !this.isOpen) return this;

		if (typeof content === 'string') {
			this.content.innerHTML = content;
		} else if (content instanceof HTMLElement) {
			this.content.innerHTML = '';
			this.content.appendChild(content);
		}

		return this;
	}

	isActive() {
		return this.isOpen;
	}
}

class HelperModule {

	getMonthName (monthIndex) {
		const declensions = ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];

		return declensions[monthIndex] || '';
	}

	upFirstLetter(str) {
		if (!str) return str;
		return str[0].toUpperCase() + str.slice(1);
	}

}

const ru = {
	name: 'фио',
	firstname: 'имя',
	lastname: 'фамилия',
	middlename: 'отчество',
	position: 'должность',
	phone: 'телефон',
	mobile: 'мобильный',
	company: 'компания',
	email: 'почта',
	city: 'город',
	country: 'страна',
	postAddress: 'почтовый адрес',
	postIndex: 'почтовый индекс',
	room: 'кабинет',
	tags: 'теги',
	tasks: 'задачи',
}
