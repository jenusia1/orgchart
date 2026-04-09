@section('page.title', 'Кабинет')

@push('js')
    <script>
        $(".department-progress").circleProgress({max:{{ $tariff->max_departments }},value:{{ $limits->departments }},textFormat:"percent"});
        $(".employee-progress").circleProgress({max:{{ $tariff->max_employees }},value:{{ $limits->employees }},textFormat:"percent"});
        $(".invite-progress").circleProgress({max:{{ $tariff->max_invites }},value:{{ $limits->invites }},textFormat:"percent"});
    </script>
@endpush

<x-app-layout>
    <div class="row">
        <div class="col-xxl-4 col-xl-6">
            <div class="card stretch stretch-full">
                <div class="card-body">
                    <div class="mb-4 text-center">
                        <div class="wd-150 ht-150 mx-auto mb-3 position-relative">
                            <div class="avatar-image wd-150 ht-150 border border-5 border-gray-3">
                                <img src="assets/images/avatar/1.png" alt="" class="img-fluid">
                            </div>
                            <div class="wd-10 ht-10 text-success rounded-circle position-absolute translate-middle" style="top: 76%; right: 10px">
                                <i class="bi bi-patch-check-fill"></i>
                            </div>
                        </div>
                        <div class="mb-4">
                            <a href="javascript:void(0);" class="fs-14 fw-bold d-block"> {{ $user->fullname }}</a>
                            <p class="fs-12 fw-normal text-muted d-block">Последний вход: </p>
                        </div>
                    </div>
                    <ul class="list-unstyled mb-4">
                        <li class="hstack justify-content-between mb-4">
                            <span class="text-muted fw-medium hstack gap-3"><i class="feather-map-pin"></i>Location</span>
                            <a href="javascript:void(0);" class="float-end">California, USA</a>
                        </li>
                        <li class="hstack justify-content-between mb-4">
                            <span class="text-muted fw-medium hstack gap-3"><i class="feather-phone"></i>Телефон</span>
                            <a href="javascript:void(0);" class="float-end">{{ $user->phone }}</a>
                        </li>
                        <li class="hstack justify-content-between mb-0">
                            <span class="text-muted fw-medium hstack gap-3"><i class="feather-mail"></i>Email</span>
                            <a href="javascript:void(0);" class="float-end">{{ $user->email }}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-xxl-8 col-xl-6">
            <div class="card border-top-0">
                <div class="card-header p-0">
                    <!-- Nav tabs -->
                    <ul class="nav nav-tabs flex-wrap w-100 text-center customers-nav-tabs" id="myTab" role="tablist">
                        <li class="nav-item flex-fill border-top" role="presentation">
                            <a href="javascript:void(0);" class="nav-link active" data-bs-toggle="tab" data-bs-target="#overviewTab" role="tab">Обзор</a>
                        </li>
                        <li class="nav-item flex-fill border-top" role="presentation">
                            <a href="javascript:void(0);" class="nav-link" data-bs-toggle="tab" data-bs-target="#billingTab" role="tab">Тариф</a>
                        </li>
                        <li class="nav-item flex-fill border-top" role="presentation">
                            <a href="javascript:void(0);" class="nav-link" data-bs-toggle="tab" data-bs-target="#importTab" role="tab">Импорт</a>
                        </li>
                        <li class="nav-item flex-fill border-top" role="presentation">
                            <a href="javascript:void(0);" class="nav-link" data-bs-toggle="tab" data-bs-target="#manualsTab" role="tab">Инструкции </a>
                        </li>
                    </ul>
                </div>
                <div class="tab-content">
                    <div class="tab-pane fade show active p-4" id="overviewTab" role="tabpanel">
                        <div class="hstack justify-content-between mb-4 pb-">
                            <div>
                                <h5 class="mb-1">Использование</h5>
                                <span class="fs-12 text-muted">Recent project progress</span>
                            </div>
                        </div>
                        <div class="row g-4 mb-4">
                            <div class="col-xxl-6 col-md-6">
                                <div class="p-3 border border-dashed border-gray-5 rounded-3 position-relative">
                                    <div class="hstack justify-content-between gap-4">
                                        <div>
                                            <h6 class="fs-14 text-truncate-1-line">Подразделения</h6>
                                            <div class="fs-12 text-muted"><span class="text-dark fw-medium">Использовано:</span> {{ $limits->departments }}/{{ $tariff->max_departments }}</div>
                                        </div>
                                        <div class="cabinet-progress department-progress"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xxl-6 col-md-6">
                                <div class="p-3 border border-dashed border-gray-5 rounded-3 position-relative">
                                    <div class="hstack justify-content-between gap-4">
                                        <div>
                                            <h6 class="fs-14 text-truncate-1-line">Сотрудники</h6>
                                            <div class="fs-12 text-muted"><span class="text-dark fw-medium">Использовано:</span> {{ $limits->employees }}/{{ $tariff->max_employees }}</div>
                                        </div>
                                        <div class="cabinet-progress employee-progress"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xxl-6 col-md-6">
                                <div class="p-3 border border-dashed border-gray-5 rounded-3 position-relative">
                                    <div class="hstack justify-content-between gap-4">
                                        <div>
                                            <h6 class="fs-14 text-truncate-1-line">Приглашений</h6>
                                            <div class="fs-12 text-muted"><span class="text-dark fw-medium">Использовано:</span> {{ $limits->invites }}/{{ $tariff->max_invites }}</div>
                                        </div>
                                        <div class="cabinet-progress invite-progress"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-dismissible mb-4 p-4 d-flex alert-soft-warning-message profile-overview-alert" role="alert">
                            <div class="me-4 d-none d-md-block">
                                <i class="feather feather-alert-triangle fs-1"></i>
                            </div>
                            <div>
                                <p class="fw-bold mb-1 text-truncate-1-line">Обратите внимание! Скоро следующий платеж.</p>
                                <p class="fs-10 fw-medium text-uppercase text-truncate-1-line mb-1">Дата платежа: <strong>{{ date_ru($subscribe->expires_at) }}</strong></p>
                                <p class="fs-10 fw-medium text-uppercase text-truncate-1-line">Сумма: <strong>{{ price($tariff->price) }}</strong></p>
                                <a href="javascript:void(0);" class="btn btn-sm bg-soft-warning text-warning d-inline-block">Оплатить сейчас</a>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        </div>
                        <div class="about-section mb-5">
                            <div class="mb-2 d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold mb-0">Нужна помощь?</h5>
                            </div>
                            <p>Поможем, просто отправьте сообщение на <a href="mailto:support@orgchart.ru">support@orgchart.ru</a></p>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="billingTab" role="tabpanel">
                        <div class="subscription-plan px-4 pt-4">
                            <div class="mb-4 d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold mb-0">Тарифный план:</h5>
                                <a href="javascript:void(0);" class="btn btn-sm btn-light-brand">4 days remaining</a>
                            </div>
                            <div class="p-4 mb-4 d-xxl-flex d-xl-block d-md-flex align-items-center justify-content-between gap-4 border border-dashed border-gray-5 rounded-1">
                                <div>
                                    <div class="fs-14 fw-bold text-dark mb-1">Ваш текущий тариф <a href="javascript:void(0);" class="badge bg-primary text-white ms-2">{{ $tariff->name }}</a></div>
                                    <div class="fs-12 text-muted">Подробнее о тарифе</div>
                                </div>
                                <div class="my-3 my-xxl-0 my-md-3 my-md-0">
                                    <div class="fs-20 text-dark"><span class="fw-bold">{{ price($tariff->price) }}</span> / <em class="fs-11 fw-medium">Месяц</em></div>
                                    <div class="fs-12 text-muted mt-1">Следующий платеж: {{ date_ru($subscribe->expires_at) }}</div>
                                </div>
                                <div class="hstack gap-3">
                                    <a href="#tariffs" class="scroll-to btn btn-light-brand">Сменить тариф</a>
                                </div>
                            </div>
                            <div id="tariffs" class="row">
                                @foreach($tariffs as $tariff)
                                <div class="col-xxl-6 col-xl-12 col-lg-6">
                                    <div class="p-4 mb-4 d-block bg-soft-100 border border-dashed border-gray-5 rounded-1 position-relative">
                                        <h6 class="fs-15 fw-bold">{{ $tariff->name }}</h6>
                                        <div class="fs-12 row mb-1">
                                            <div class="col-sm-7 fw-medium">Подразделений:</div>
                                            <div class="col-sm-5">{{ $tariff->max_departments }}</div>
                                        </div>
                                        <div class="fs-12 row mb-1">
                                            <div class="col-sm-7 fw-medium">Сотрудников:</div>
                                            <div class="col-sm-5">{{ $tariff->max_employees }}</div>
                                        </div>
                                        <div class="fs-12 row mb-1">
                                            <div class="col-sm-7 fw-medium">Приглашений по e-mail:</div>
                                            <div class="col-sm-5">{{ $tariff->max_invites }}</div>
                                        </div>
                                        <div class="fs-12 row mb-1">
                                            <div class="col-sm-7 fw-medium">Онлайн-конструктор:</div>
                                            <div class="col-sm-5">{{ $tariff->editable ? 'Да' : 'Нет' }}</div>
                                        </div>
                                        <div class="mt-4"><span class="fs-16 fw-bold text-dark">{{ price($tariff->price) }}</span> / <em class="fs-11 fw-medium">Месяц</em></div>
                                        @if ($tariff->id === $subscribe->tariff_id)
                                        <div class="position-absolute top-0 start-50 translate-middle">
                                            <i class="feather-check fs-12 bg-primary text-white p-1 rounded-circle"></i>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="card mt-5">
                                <x-form action="{{ route('payment.promocode') }}" class="ajax card-body">
                                    <h6 class="fw-bold">Есть промокод?</h6>
                                    <p class="fs-11 text-muted">Отлично! Смело применяйте.</p>
                                    <div class="my-2 py-2">
                                        <x-input placeholder="Введите промокод" name="promocode" required></x-input>
                                    </div>
                                    <div class="d-sm-flex gap-2">
                                        <x-button type="">Применить</x-button>
                                    </div>
                                </x-form>
                            </div>
                            <div class="card mt-5">
                                <x-form action="{{ route('payment.document') }}" class="ajax card-body">
                                    <h6 class="fw-bold">Есть платёжка?</h6>
                                    <p class="fs-11 text-muted">Бывает, что платёж не проходит. Отправьте документ нам, во всём разберёмся!</p>
                                    <x-input-file name="payment" class="my-2 py-2">Загрузить документ</x-input-file>
                                    <div class="d-sm-flex gap-2">
                                        <x-button>Отправить</x-button>
                                    </div>
                                </x-form>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="importTab" role="tabpanel">
                        <div class="development-connections p-4 pb-0">
                            <div class="mb-4 d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold">Excel файл:</h5>
                            </div>
                            <div class="hstack justify-content-between p-4 mb-3 border border-dashed border-gray-3 rounded-1">
                                <div class="hstack me-4">
                                    <div class="wd-40">
                                        <img src="assets/images/brand/google-drive.png" class="img-fluid" alt="">
                                    </div>
                                    <div class="ms-4">
                                        <a href="javascript:void(0);" class="fw-bold mb-1 text-truncate-1-line">Google Drive: Cloud Storage & File Sharing</a>
                                        <div class="fs-12 text-muted text-truncate-1-line">Google's powerful search capabilities are embedded in Drive and offer speed, reliability, and collaboration. And features like Drive search chips help your team ...</div>
                                        <x-form action="/api/schemas/import" class="mt-5 ajax">
                                            <x-input type="hidden" name="source" value="excel" />
                                            <x-input type="hidden" name="target" value="draft" />
                                            <x-input-file accept=".xls,.xlsx">Загрузить оргсхему</x-input-file>
                                            <x-button class="mt-3">Загрузить</x-button>
                                        </x-form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="social-connections px-4 mb-4">
                            <div class="mb-4 d-flex align-items-center justify-content-between">
                                <h5 class="fw-bold">LDAP:</h5>
                            </div>
                            <div class="hstack justify-content-between p-4 mb-3 border border-dashed border-gray-3 rounded-1">
                                <div class="hstack me-4">
                                    <div class="wd-40">
                                        <img src="assets/images/brand/facebook.png" class="img-fluid" alt="">
                                    </div>
                                    <div class="ms-4">
                                        <a href="javascript:void(0);" class="fw-bold mb-1 text-truncate-1-line">Facebook: The World Most Popular Social Network</a>
                                        <div class="fs-12 text-muted text-truncate-1-line">Create an account or log into Facebook. Connect with friends, family and other people you know. Share photos and videos, send messages and get updates.</div>
                                        <x-form action="/api/schemas/import" class="mt-5 ajax">
                                            <x-input type="hidden" name="source" value="ldap" />
                                            <x-input type="hidden" name="target" value="draft" />
                                            <div class="mb-3">
                                                <label class="form-label">Сервер</label>
                                                <x-input name="host" />
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Пользователь</label>
                                                <x-input name="host" />
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Пароль</label>
                                                <x-input name="host" type="password" />
                                            </div>
                                            <x-button>Импортировать</x-button>
                                        </x-form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="manualsTab" role="tabpanel">
                        <div class="card-body">
                            <div class="row">
                                @foreach($manuals as $manual)
                                    <div class="col-md-6 col-sm-12">
                                        <div class="card stretch stretch-full">
                                            <div class="card-body">
                                                <div class="avatar-text rounded-2 mb-4">
                                                    <i class="feather-archive"></i>
                                                </div>
                                                <h6 class="fw-bold mb-3 text-truncate-1-line">{{ $manual->title }}</h6>
                                                <p class="text-muted mb-4 text-truncate-3-line">{{ $manual->content }}</p>
                                                <a href="{{ $manual->url }}" class="d-block fs-10 fw-bold text-dark text-uppercase text-spacing-1">Learn More →</a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
