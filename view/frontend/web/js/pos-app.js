define(['react', 'react-dom', 'jquery'], function (React, ReactDOM, $) {
    'use strict';

    var CART_KEY = 'magentopos_pos_cart_v1';
    var TOKEN_KEY = 'magentopos_pos_token_v1';
    var USER_KEY = 'magentopos_pos_user_v1';
    var OFFLINE_QUEUE_KEY = 'magentopos_pos_offline_queue_v1';
    var formatterCache = {};

    function formatMoney(value, currency) {
        var amount = Number(value || 0);
        if (!formatterCache[currency]) {
            try {
                formatterCache[currency] = new Intl.NumberFormat(undefined, {
                    style: 'currency',
                    currency: currency
                });
            } catch (e) {
                formatterCache[currency] = null;
            }
        }

        if (formatterCache[currency]) {
            return formatterCache[currency].format(amount);
        }

        return currency + ' ' + amount.toFixed(2);
    }

    function formatDateInput(date) {
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    function loadCart() {
        try {
            var raw = window.localStorage.getItem(CART_KEY);
            if (!raw) {
                return [];
            }
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveCart(items) {
        try {
            window.localStorage.setItem(CART_KEY, JSON.stringify(items));
        } catch (e) {
            // Ignore storage failures to keep checkout usable.
        }
    }

    function loadToken() {
        try {
            return window.localStorage.getItem(TOKEN_KEY) || '';
        } catch (e) {
            return '';
        }
    }

    function saveToken(token) {
        try {
            window.localStorage.setItem(TOKEN_KEY, token);
        } catch (e) {
            // Ignore storage failures to keep login usable.
        }
    }

    function clearToken() {
        try {
            window.localStorage.removeItem(TOKEN_KEY);
        } catch (e) {
            // Ignore storage failures.
        }
    }

    function loadUser() {
        try {
            var raw = window.localStorage.getItem(USER_KEY);
            if (!raw) {
                return null;
            }
            return JSON.parse(raw) || null;
        } catch (e) {
            return null;
        }
    }

    function loadOfflineQueue() {
        try {
            var raw = window.localStorage.getItem(OFFLINE_QUEUE_KEY);
            if (!raw) {
                return [];
            }
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveOfflineQueue(queue) {
        try {
            window.localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(queue || []));
        } catch (e) {
            // Ignore storage failures.
        }
    }

    function saveUser(user) {
        try {
            window.localStorage.setItem(USER_KEY, JSON.stringify(user || {}));
        } catch (e) {
            // Ignore storage failures.
        }
    }

    function clearUser() {
        try {
            window.localStorage.removeItem(USER_KEY);
        } catch (e) {
            // Ignore storage failures.
        }
    }

    function getTotals(items) {
        var subtotal = 0;
        var count = 0;
        items.forEach(function (item) {
            subtotal += item.price * item.qty;
            count += item.qty;
        });
        return {
            subtotal: subtotal,
            count: count
        };
    }

    function apiRequest(options, token) {
        var request = $.extend(true, {}, options);
        request.headers = request.headers || {};
        if (token) {
            request.headers.Authorization = 'Bearer ' + token;
        }
        return $.ajax(request);
    }

    function App(props) {
        var cartState = React.useState(loadCart());
        var cartItems = cartState[0];
        var setCartItems = cartState[1];
        var productsState = React.useState([]);
        var products = productsState[0];
        var setProducts = productsState[1];
        var queryState = React.useState('');
        var query = queryState[0];
        var setQuery = queryState[1];
        var loadingState = React.useState(false);
        var loading = loadingState[0];
        var setLoading = loadingState[1];
        var errorState = React.useState('');
        var error = errorState[0];
        var setError = errorState[1];
        var updatedState = React.useState(null);
        var lastUpdated = updatedState[0];
        var setLastUpdated = updatedState[1];
        var onlineState = React.useState(typeof navigator !== 'undefined' ? navigator.onLine : true);
        var isOnline = onlineState[0];
        var setIsOnline = onlineState[1];
        var authState = React.useState(loadToken());
        var authToken = authState[0];
        var setAuthToken = authState[1];
        var userState = React.useState(loadUser());
        var currentUser = userState[0];
        var setCurrentUser = userState[1];
        var loginFieldsState = React.useState({ username: '', password: '' });
        var loginFields = loginFieldsState[0];
        var setLoginFields = loginFieldsState[1];
        var loginErrorState = React.useState('');
        var loginError = loginErrorState[0];
        var setLoginError = loginErrorState[1];
        var loginLoadingState = React.useState(false);
        var loginLoading = loginLoadingState[0];
        var setLoginLoading = loginLoadingState[1];
        var customerQueryState = React.useState('');
        var customerQuery = customerQueryState[0];
        var setCustomerQuery = customerQueryState[1];
        var customerResultsState = React.useState([]);
        var customerResults = customerResultsState[0];
        var setCustomerResults = customerResultsState[1];
        var selectedCustomerState = React.useState(null);
        var selectedCustomer = selectedCustomerState[0];
        var setSelectedCustomer = selectedCustomerState[1];
        var holdsState = React.useState([]);
        var holds = holdsState[0];
        var setHolds = holdsState[1];
        var holdLabelState = React.useState('');
        var holdLabel = holdLabelState[0];
        var setHoldLabel = holdLabelState[1];
        var actionMessageState = React.useState('');
        var actionMessage = actionMessageState[0];
        var setActionMessage = actionMessageState[1];
        var actionErrorState = React.useState('');
        var actionError = actionErrorState[0];
        var setActionError = actionErrorState[1];
        var actionLoadingState = React.useState(false);
        var actionLoading = actionLoadingState[0];
        var setActionLoading = actionLoadingState[1];
        var splitState = React.useState({ cash: '', card: '', gift: '' });
        var splitTender = splitState[0];
        var setSplitTender = splitState[1];
        var couponState = React.useState('');
        var couponCode = couponState[0];
        var setCouponCode = couponState[1];
        var viewState = React.useState('sell');
        var activeView = viewState[0];
        var setActiveView = viewState[1];
        var orderQueryState = React.useState('');
        var orderQuery = orderQueryState[0];
        var setOrderQuery = orderQueryState[1];
        var orderResultsState = React.useState([]);
        var orderResults = orderResultsState[0];
        var setOrderResults = orderResultsState[1];
        var selectedOrderState = React.useState(null);
        var selectedOrder = selectedOrderState[0];
        var setSelectedOrder = selectedOrderState[1];
        var refundQtyState = React.useState({});
        var refundQty = refundQtyState[0];
        var setRefundQty = refundQtyState[1];
        var returnsMessageState = React.useState('');
        var returnsMessage = returnsMessageState[0];
        var setReturnsMessage = returnsMessageState[1];
        var returnsErrorState = React.useState('');
        var returnsError = returnsErrorState[0];
        var setReturnsError = returnsErrorState[1];
        var returnsLoadingState = React.useState(false);
        var returnsLoading = returnsLoadingState[0];
        var setReturnsLoading = returnsLoadingState[1];
        var reportFromState = React.useState(formatDateInput(new Date(Date.now() - 6 * 24 * 60 * 60 * 1000)));
        var reportFrom = reportFromState[0];
        var setReportFrom = reportFromState[1];
        var reportToState = React.useState(formatDateInput(new Date()));
        var reportTo = reportToState[0];
        var setReportTo = reportToState[1];
        var salesReportState = React.useState(null);
        var salesReport = salesReportState[0];
        var setSalesReport = salesReportState[1];
        var profitReportState = React.useState(null);
        var profitReport = profitReportState[0];
        var setProfitReport = profitReportState[1];
        var offlineQueueState = React.useState(loadOfflineQueue());
        var offlineQueue = offlineQueueState[0];
        var setOfflineQueue = offlineQueueState[1];

        var endpoints = {
            products: props.productsUrl,
            login: props.loginUrl,
            customers: props.apiBase ? props.apiBase + '/customers' : '',
            order: props.apiBase ? props.apiBase + '/order' : '',
            hold: props.apiBase ? props.apiBase + '/hold' : '',
            holds: props.apiBase ? props.apiBase + '/holds' : '',
            resume: props.apiBase ? props.apiBase + '/resume' : '',
            orders: props.apiBase ? props.apiBase + '/orders' : '',
            refund: props.apiBase ? props.apiBase + '/refund' : '',
            reportSales: props.apiBase ? props.apiBase + '/reports_sales' : '',
            reportProfit: props.apiBase ? props.apiBase + '/reports_profitloss' : ''
        };

        React.useEffect(function () {
            var handleStatus = function () {
                setIsOnline(navigator.onLine);
            };
            window.addEventListener('online', handleStatus);
            window.addEventListener('offline', handleStatus);
            return function () {
                window.removeEventListener('online', handleStatus);
                window.removeEventListener('offline', handleStatus);
            };
        }, []);

        React.useEffect(function () {
            saveCart(cartItems);
        }, [cartItems]);

        React.useEffect(function () {
            saveOfflineQueue(offlineQueue);
        }, [offlineQueue]);

        React.useEffect(function () {
            if (!authToken) {
                return;
            }
            if (!endpoints.products) {
                setError('Products endpoint is missing.');
                return;
            }

            var timer = window.setTimeout(function () {
                setLoading(true);
                setError('');
                apiRequest({
                    url: endpoints.products,
                    data: {
                        q: query,
                        limit: 24
                    },
                    dataType: 'json'
                }, authToken).done(function (data) {
                    setProducts((data && data.items) ? data.items : []);
                    setLastUpdated(new Date());
                    setLoading(false);
                }).fail(function (xhr) {
                    if (xhr && xhr.status === 401) {
                        clearToken();
                        clearUser();
                        setAuthToken('');
                        setCurrentUser(null);
                    } else {
                        setError('Unable to load products. Check the API response.');
                    }
                    setLoading(false);
                });
            }, 250);

            return function () {
                window.clearTimeout(timer);
            };
        }, [query, endpoints.products, authToken]);

        React.useEffect(function () {
            if (!authToken || !endpoints.customers) {
                return;
            }
            if (!customerQuery) {
                setCustomerResults([]);
                return;
            }
            var timer = window.setTimeout(function () {
                apiRequest({
                    url: endpoints.customers,
                    data: {
                        q: customerQuery,
                        limit: 8
                    },
                    dataType: 'json'
                }, authToken).done(function (data) {
                    setCustomerResults((data && data.items) ? data.items : []);
                }).fail(function () {
                    setCustomerResults([]);
                });
            }, 300);

            return function () {
                window.clearTimeout(timer);
            };
        }, [customerQuery, endpoints.customers, authToken]);

        React.useEffect(function () {
            if (!authToken || !endpoints.holds) {
                return;
            }
            apiRequest({
                url: endpoints.holds,
                dataType: 'json'
            }, authToken).done(function (data) {
                setHolds((data && data.items) ? data.items : []);
            }).fail(function () {
                setHolds([]);
            });
        }, [authToken, endpoints.holds]);

        React.useEffect(function () {
            if (!authToken || !endpoints.orders) {
                return;
            }
            if (!orderQuery) {
                setOrderResults([]);
                return;
            }
            var timer = window.setTimeout(function () {
                apiRequest({
                    url: endpoints.orders,
                    data: {
                        q: orderQuery,
                        limit: 10,
                        include_items: 1
                    },
                    dataType: 'json'
                }, authToken).done(function (data) {
                    setOrderResults((data && data.items) ? data.items : []);
                }).fail(function () {
                    setOrderResults([]);
                });
            }, 300);

            return function () {
                window.clearTimeout(timer);
            };
        }, [orderQuery, endpoints.orders, authToken]);

        React.useEffect(function () {
            if (!authToken || !endpoints.reportSales || !endpoints.reportProfit) {
                return;
            }
            apiRequest({
                url: endpoints.reportSales,
                data: { from: reportFrom, to: reportTo },
                dataType: 'json'
            }, authToken).done(function (data) {
                setSalesReport(data || null);
            });

            apiRequest({
                url: endpoints.reportProfit,
                data: { from: reportFrom, to: reportTo },
                dataType: 'json'
            }, authToken).done(function (data) {
                setProfitReport(data || null);
            });
        }, [authToken, endpoints.reportSales, endpoints.reportProfit, reportFrom, reportTo]);

        function updateLoginField(key, value) {
            setLoginFields(function (current) {
                var next = $.extend({}, current);
                next[key] = value;
                return next;
            });
        }

        function handleLogin(event) {
            event.preventDefault();
            if (!endpoints.login) {
                setLoginError('Login endpoint is missing.');
                return;
            }
            if (!loginFields.username || !loginFields.password) {
                setLoginError('Enter your admin username and password.');
                return;
            }
            setLoginLoading(true);
            setLoginError('');
            apiRequest({
                url: endpoints.login,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    username: loginFields.username,
                    password: loginFields.password
                }),
                dataType: 'json'
            }, '').done(function (data) {
                if (data && data.token) {
                    saveToken(data.token);
                    saveUser(data.user || null);
                    setAuthToken(data.token);
                    setCurrentUser(data.user || null);
                    setLoginFields({ username: '', password: '' });
                } else {
                    setLoginError('Login failed.');
                }
                setLoginLoading(false);
            }).fail(function (xhr) {
                var message = 'Login failed. Verify your credentials.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setLoginError(message);
                setLoginLoading(false);
            });
        }

        function handleLogout() {
            clearToken();
            clearUser();
            setAuthToken('');
            setCurrentUser(null);
            setCartItems([]);
            setProducts([]);
            setCustomerResults([]);
            setSelectedCustomer(null);
        }

        function addToCart(product) {
            setCartItems(function (current) {
                var next = current.slice();
                var index = -1;
                for (var i = 0; i < next.length; i += 1) {
                    if (next[i].sku === product.sku) {
                        index = i;
                        break;
                    }
                }
                if (index > -1) {
                    next[index].qty += 1;
                } else {
                    next.push({
                        sku: product.sku,
                        name: product.name,
                        price: Number(product.final_price || product.price || 0),
                        qty: 1
                    });
                }
                return next;
            });
        }

        function updateQty(sku, delta) {
            setCartItems(function (current) {
                return current.map(function (item) {
                    if (item.sku !== sku) {
                        return item;
                    }
                    var nextQty = item.qty + delta;
                    return {
                        sku: item.sku,
                        name: item.name,
                        price: item.price,
                        qty: nextQty < 1 ? 1 : nextQty
                    };
                });
            });
        }

        function removeItem(sku) {
            setCartItems(function (current) {
                return current.filter(function (item) {
                    return item.sku !== sku;
                });
            });
        }

        function clearCart() {
            setCartItems([]);
            setCouponCode('');
            setSplitTender({ cash: '', card: '', gift: '' });
        }

        function selectCustomer(customer) {
            setSelectedCustomer(customer);
            setCustomerQuery('');
            setCustomerResults([]);
        }

        function buildOrderPayload(paymentMethod) {
            var payload = {
                items: cartItems.map(function (item) {
                    return {
                        sku: item.sku,
                        qty: item.qty
                    };
                }),
                payment_method: paymentMethod
            };
            if (selectedCustomer && selectedCustomer.id) {
                payload.customer_id = selectedCustomer.id;
                payload.customer_email = selectedCustomer.email || '';
            }
            if (couponCode) {
                payload.coupon_code = couponCode;
            }
            if (paymentMethod === 'pos_split') {
                payload.tenders = [
                    { type: 'cash', amount: Number(splitTender.cash || 0) },
                    { type: 'card', amount: Number(splitTender.card || 0) },
                    { type: 'gift', amount: Number(splitTender.gift || 0) }
                ];
            }
            return payload;
        }

        function queueOfflineOrder(payload) {
            var entry = {
                id: 'offline-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
                created_at: new Date().toISOString(),
                items_count: totals.count,
                total: totals.subtotal,
                payload: payload
            };
            setOfflineQueue(function (current) {
                return [entry].concat(current);
            });
        }

        function syncOfflineOrders() {
            if (!offlineQueue.length || !endpoints.order) {
                return;
            }
            if (!isOnline) {
                setActionError('Offline: unable to sync queued orders.');
                return;
            }
            setActionLoading(true);
            setActionError('');
            setActionMessage('');
            var pending = offlineQueue.slice();
            var synced = 0;

            function processNext() {
                if (!pending.length) {
                    setOfflineQueue([]);
                    setActionMessage('Synced ' + synced + ' queued order(s).');
                    setActionLoading(false);
                    return;
                }
                var next = pending.shift();
                apiRequest({
                    url: endpoints.order,
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(next.payload),
                    dataType: 'json'
                }, authToken).done(function () {
                    synced += 1;
                    processNext();
                }).fail(function () {
                    setOfflineQueue([next].concat(pending));
                    setActionError('Unable to sync queued orders.');
                    setActionLoading(false);
                });
            }

            processNext();
        }

        function handleCheckout(paymentMethod) {
            if (!endpoints.order) {
                setActionError('Order endpoint is missing.');
                return;
            }
            if (!cartItems.length) {
                return;
            }
            var payload = buildOrderPayload(paymentMethod);
            if (!isOnline) {
                queueOfflineOrder(payload);
                setActionMessage('Order queued for sync.');
                setActionError('');
                clearCart();
                return;
            }
            if (paymentMethod === 'pos_split') {
                var total = getTotals(cartItems).subtotal;
                var splitTotal = Number(splitTender.cash || 0) + Number(splitTender.card || 0) + Number(splitTender.gift || 0);
                if (Math.abs(splitTotal - total) > 0.01) {
                    setActionError('Split tender must match the total.');
                    return;
                }
            }
            setActionLoading(true);
            setActionError('');
            setActionMessage('');
            apiRequest({
                url: endpoints.order,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                dataType: 'json'
            }, authToken).done(function (data) {
                var orderId = data && data.increment_id ? data.increment_id : 'Order created';
                setActionMessage('Success: ' + orderId);
                clearCart();
                setActionLoading(false);
            }).fail(function (xhr) {
                var message = 'Unable to place order.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setActionError(message);
                setActionLoading(false);
            });
        }

        function handleHold() {
            if (!endpoints.hold) {
                setActionError('Hold endpoint is missing.');
                return;
            }
            if (!cartItems.length) {
                return;
            }
            setActionLoading(true);
            setActionError('');
            setActionMessage('');
            apiRequest({
                url: endpoints.hold,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    label: holdLabel,
                    items: cartItems.map(function (item) {
                        return {
                            sku: item.sku,
                            qty: item.qty
                        };
                    }),
                    customer_id: selectedCustomer ? selectedCustomer.id : null,
                    customer_email: selectedCustomer ? selectedCustomer.email : ''
                }),
                dataType: 'json'
            }, authToken).done(function (data) {
                setActionMessage('Cart held: ' + (data && data.label ? data.label : 'Hold'));
                setHoldLabel('');
                clearCart();
                apiRequest({
                    url: endpoints.holds,
                    dataType: 'json'
                }, authToken).done(function (holdData) {
                    setHolds((holdData && holdData.items) ? holdData.items : []);
                });
                setActionLoading(false);
            }).fail(function (xhr) {
                var message = 'Unable to hold cart.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setActionError(message);
                setActionLoading(false);
            });
        }

        function handleResume(holdId) {
            if (!endpoints.resume) {
                setActionError('Resume endpoint is missing.');
                return;
            }
            setActionLoading(true);
            setActionError('');
            setActionMessage('');
            apiRequest({
                url: endpoints.resume,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ hold_id: holdId }),
                dataType: 'json'
            }, authToken).done(function (data) {
                var items = (data && data.items) ? data.items : [];
                setCartItems(items.map(function (item) {
                    return {
                        sku: item.sku,
                        name: item.name,
                        price: Number(item.price || 0),
                        qty: Number(item.qty || 1)
                    };
                }));
                if (data && data.customer_id) {
                    setSelectedCustomer({
                        id: data.customer_id,
                        email: data.customer_email || ''
                    });
                }
                apiRequest({
                    url: endpoints.holds,
                    dataType: 'json'
                }, authToken).done(function (holdData) {
                    setHolds((holdData && holdData.items) ? holdData.items : []);
                });
                setActionLoading(false);
            }).fail(function (xhr) {
                var message = 'Unable to resume cart.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setActionError(message);
                setActionLoading(false);
            });
        }

        function updateSplitTender(key, value) {
            setSplitTender(function (current) {
                var next = $.extend({}, current);
                next[key] = value;
                return next;
            });
        }

        function selectOrder(order) {
            setSelectedOrder(order);
            var nextQty = {};
            (order.items || []).forEach(function (item) {
                nextQty[item.item_id] = item.qty_refundable || 0;
            });
            setRefundQty(nextQty);
            setReturnsMessage('');
            setReturnsError('');
        }

        function updateRefundQty(itemId, value) {
            setRefundQty(function (current) {
                var next = $.extend({}, current);
                next[itemId] = value;
                return next;
            });
        }

        function handleRefund() {
            if (!selectedOrder || !endpoints.refund) {
                return;
            }
            var items = [];
            Object.keys(refundQty).forEach(function (key) {
                var qty = Number(refundQty[key] || 0);
                if (qty > 0) {
                    items.push({ item_id: Number(key), qty: qty });
                }
            });
            if (!items.length) {
                setReturnsError('Select items to refund.');
                return;
            }
            setReturnsLoading(true);
            setReturnsError('');
            setReturnsMessage('');
            apiRequest({
                url: endpoints.refund,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ order_id: selectedOrder.order_id, items: items }),
                dataType: 'json'
            }, authToken).done(function () {
                setReturnsMessage('Refund processed.');
                setReturnsLoading(false);
            }).fail(function (xhr) {
                var message = 'Unable to process refund.';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setReturnsError(message);
                setReturnsLoading(false);
            });
        }

        function setQuickRange(days) {
            var to = new Date();
            var from = new Date();
            from.setDate(to.getDate() - (days - 1));
            setReportFrom(formatDateInput(from));
            setReportTo(formatDateInput(to));
        }

        if (!authToken) {
            return React.createElement(
                'div',
                { className: 'magentopos-pos magentopos-pos--login' },
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__login-card' },
                    React.createElement('div', { className: 'magentopos-pos__login-title' }, 'POS Admin Login'),
                    React.createElement('div', { className: 'magentopos-pos__login-subtitle' }, 'Use your Magento admin credentials.'),
                    loginError ? React.createElement('div', { className: 'magentopos-pos__error' }, loginError) : null,
                    React.createElement(
                        'form',
                        { className: 'magentopos-pos__login-form', onSubmit: handleLogin },
                        React.createElement('input', {
                            type: 'text',
                            placeholder: 'Admin username',
                            value: loginFields.username,
                            onChange: function (event) {
                                updateLoginField('username', event.target.value);
                            }
                        }),
                        React.createElement('input', {
                            type: 'password',
                            placeholder: 'Password',
                            value: loginFields.password,
                            onChange: function (event) {
                                updateLoginField('password', event.target.value);
                            }
                        }),
                        React.createElement(
                            'button',
                            { className: 'magentopos-pos__primary', disabled: loginLoading },
                            loginLoading ? 'Signing in...' : 'Sign in'
                        )
                    )
                )
            );
        }

        var totals = getTotals(cartItems);
        var content = null;

        if (activeView === 'sell') {
            content = React.createElement(
                'div',
                { className: 'magentopos-pos__layout' },
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel magentopos-pos__panel--catalog' },
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__panel-head' },
                        React.createElement('h2', null, 'Catalog'),
                        React.createElement('span', null, loading ? 'Loading...' : products.length + ' results')
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__search' },
                        React.createElement('input', {
                            type: 'search',
                            placeholder: 'Search or scan barcode',
                            value: query,
                            onChange: function (event) {
                                setQuery(event.target.value);
                            }
                        }),
                        React.createElement(
                            'button',
                            {
                                className: 'magentopos-pos__ghost',
                                onClick: function () {
                                    setQuery('');
                                }
                            },
                            'Clear'
                        )
                    ),
                    error ? React.createElement('div', { className: 'magentopos-pos__error' }, error) : null,
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__grid' },
                        products.map(function (product) {
                            return React.createElement(
                                'button',
                                {
                                    key: product.sku,
                                    className: 'magentopos-pos__card',
                                    onClick: function () {
                                        addToCart(product);
                                    }
                                },
                                React.createElement('img', {
                                    src: product.image,
                                    alt: product.name
                                }),
                                React.createElement(
                                    'div',
                                    { className: 'magentopos-pos__card-body' },
                                    React.createElement('div', { className: 'magentopos-pos__card-name' }, product.name),
                                    React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__card-meta' },
                                        React.createElement('span', null, product.sku),
                                        React.createElement(
                                            'strong',
                                            null,
                                            formatMoney(product.final_price || product.price, props.currency)
                                        )
                                    )
                                )
                            );
                        })
                    )
                ),
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel magentopos-pos__panel--cart' },
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__panel-head' },
                        React.createElement('h2', null, 'Current Cart'),
                        React.createElement(
                            'button',
                            {
                                className: 'magentopos-pos__ghost',
                                onClick: clearCart,
                                disabled: cartItems.length === 0
                            },
                            'New Cart'
                        )
                    ),
                    actionMessage ? React.createElement('div', { className: 'magentopos-pos__success' }, actionMessage) : null,
                    actionError ? React.createElement('div', { className: 'magentopos-pos__error' }, actionError) : null,
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__cart' },
                        cartItems.length === 0
                            ? React.createElement('div', { className: 'magentopos-pos__empty' }, 'Scan or tap a product to start.')
                            : cartItems.map(function (item) {
                                return React.createElement(
                                    'div',
                                    { className: 'magentopos-pos__cart-item', key: item.sku },
                                    React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__cart-info' },
                                        React.createElement('div', { className: 'magentopos-pos__cart-name' }, item.name),
                                        React.createElement('div', { className: 'magentopos-pos__cart-sku' }, item.sku)
                                    ),
                                    React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__cart-actions' },
                                        React.createElement(
                                            'button',
                                            {
                                                className: 'magentopos-pos__icon',
                                                onClick: function () {
                                                    updateQty(item.sku, -1);
                                                }
                                            },
                                            '-'
                                        ),
                                        React.createElement('span', { className: 'magentopos-pos__qty' }, item.qty),
                                        React.createElement(
                                            'button',
                                            {
                                                className: 'magentopos-pos__icon',
                                                onClick: function () {
                                                    updateQty(item.sku, 1);
                                                }
                                            },
                                            '+'
                                        ),
                                        React.createElement(
                                            'button',
                                            {
                                                className: 'magentopos-pos__link',
                                                onClick: function () {
                                                    removeItem(item.sku);
                                                }
                                            },
                                            'Remove'
                                        )
                                    ),
                                    React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__cart-price' },
                                        formatMoney(item.price * item.qty, props.currency)
                                    )
                                );
                            })
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__summary' },
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__summary-row' },
                            React.createElement('span', null, 'Subtotal'),
                            React.createElement('strong', null, formatMoney(totals.subtotal, props.currency))
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__summary-row' },
                            React.createElement('span', null, 'Tax'),
                            React.createElement('strong', null, formatMoney(0, props.currency))
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__summary-row total' },
                            React.createElement('span', null, 'Total'),
                            React.createElement('strong', null, formatMoney(totals.subtotal, props.currency))
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__field' },
                            React.createElement('label', null, 'Coupon'),
                            React.createElement('input', {
                                type: 'text',
                                placeholder: 'Optional coupon code',
                                value: couponCode,
                                onChange: function (event) {
                                    setCouponCode(event.target.value);
                                }
                            })
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__checkout' },
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__primary',
                                    disabled: cartItems.length === 0 || actionLoading,
                                    onClick: function () {
                                        handleCheckout('pos_card');
                                    }
                                },
                                'Charge Card'
                            ),
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__secondary',
                                    disabled: cartItems.length === 0 || actionLoading,
                                    onClick: function () {
                                        handleCheckout('pos_cash');
                                    }
                                },
                                'Cash'
                            )
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__checkout' },
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__secondary',
                                    disabled: cartItems.length === 0 || actionLoading,
                                    onClick: function () {
                                        handleCheckout('pos_gift');
                                    }
                                },
                                'Gift Card'
                            ),
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__secondary',
                                    disabled: cartItems.length === 0 || actionLoading,
                                    onClick: function () {
                                        handleCheckout('pos_split');
                                    }
                                },
                                'Split'
                            )
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__split' },
                            React.createElement('label', null, 'Split tender'),
                            React.createElement(
                                'div',
                                { className: 'magentopos-pos__split-grid' },
                                React.createElement('input', {
                                    type: 'number',
                                    step: '0.01',
                                    placeholder: 'Cash',
                                    value: splitTender.cash,
                                    onChange: function (event) {
                                        updateSplitTender('cash', event.target.value);
                                    }
                                }),
                                React.createElement('input', {
                                    type: 'number',
                                    step: '0.01',
                                    placeholder: 'Card',
                                    value: splitTender.card,
                                    onChange: function (event) {
                                        updateSplitTender('card', event.target.value);
                                    }
                                }),
                                React.createElement('input', {
                                    type: 'number',
                                    step: '0.01',
                                    placeholder: 'Gift',
                                    value: splitTender.gift,
                                    onChange: function (event) {
                                        updateSplitTender('gift', event.target.value);
                                    }
                                })
                            )
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__quick' },
                            React.createElement('span', null, 'Next:'),
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__ghost',
                                    disabled: cartItems.length === 0 || actionLoading,
                                    onClick: handleHold
                                },
                                'Hold'
                            ),
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__ghost',
                                    onClick: function () {
                                        setActiveView('returns');
                                    }
                                },
                                'Refund'
                            ),
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__ghost',
                                    onClick: function () {
                                        setActiveView('returns');
                                    }
                                },
                                'Customer'
                            )
                        ),
                        React.createElement(
                            'div',
                            { className: 'magentopos-pos__field' },
                            React.createElement('label', null, 'Hold label'),
                            React.createElement('input', {
                                type: 'text',
                                placeholder: 'Optional label',
                                value: holdLabel,
                                onChange: function (event) {
                                    setHoldLabel(event.target.value);
                                }
                            })
                        )
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__section' },
                        React.createElement('h3', null, 'Customer'),
                        selectedCustomer
                            ? React.createElement(
                                'div',
                                { className: 'magentopos-pos__chip' },
                                React.createElement('span', null, selectedCustomer.name || selectedCustomer.email || 'Customer'),
                                React.createElement(
                                    'button',
                                    {
                                        className: 'magentopos-pos__link',
                                        onClick: function () {
                                            setSelectedCustomer(null);
                                        }
                                    },
                                    'Clear'
                                )
                            )
                            : null,
                        React.createElement('input', {
                            type: 'search',
                            placeholder: 'Search customers by name or email',
                            value: customerQuery,
                            onChange: function (event) {
                                setCustomerQuery(event.target.value);
                            }
                        }),
                        customerResults.length
                            ? React.createElement(
                                'div',
                                { className: 'magentopos-pos__list' },
                                customerResults.map(function (customer) {
                                    return React.createElement(
                                        'button',
                                        {
                                            key: customer.id,
                                            className: 'magentopos-pos__list-item',
                                            onClick: function () {
                                                selectCustomer(customer);
                                            }
                                        },
                                        React.createElement('strong', null, customer.name || customer.email),
                                        React.createElement('span', null, customer.email)
                                    );
                                })
                            )
                            : null
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__section' },
                        React.createElement('h3', null, 'Held carts'),
                        holds.length === 0
                            ? React.createElement('div', { className: 'magentopos-pos__empty' }, 'No held carts yet.')
                            : React.createElement(
                                'div',
                                { className: 'magentopos-pos__list' },
                                holds.map(function (hold) {
                                    return React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__list-row', key: hold.hold_id },
                                        React.createElement(
                                            'div',
                                            { className: 'magentopos-pos__list-copy' },
                                            React.createElement('strong', null, hold.label || 'Hold'),
                                            React.createElement('span', null, hold.items_count + ' items')
                                        ),
                                        React.createElement(
                                            'button',
                                            {
                                                className: 'magentopos-pos__ghost',
                                                onClick: function () {
                                                    handleResume(hold.hold_id);
                                                }
                                            },
                                            'Resume'
                                        )
                                    );
                                })
                            )
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__section' },
                        React.createElement('h3', null, 'Offline queue'),
                        offlineQueue.length === 0
                            ? React.createElement('div', { className: 'magentopos-pos__empty' }, 'No queued orders.')
                            : React.createElement(
                                'div',
                                { className: 'magentopos-pos__list' },
                                offlineQueue.map(function (entry) {
                                    return React.createElement(
                                        'div',
                                        { className: 'magentopos-pos__list-row', key: entry.id },
                                        React.createElement(
                                            'div',
                                            { className: 'magentopos-pos__list-copy' },
                                            React.createElement('strong', null, entry.items_count + ' items'),
                                            React.createElement('span', null, formatMoney(entry.total, props.currency))
                                        ),
                                        React.createElement(
                                            'span',
                                            { className: 'magentopos-pos__muted' },
                                            entry.created_at ? entry.created_at.split('T')[0] : ''
                                        )
                                    );
                                })
                            ),
                        offlineQueue.length && isOnline
                            ? React.createElement(
                                'button',
                                { className: 'magentopos-pos__secondary', onClick: syncOfflineOrders },
                                'Sync queued orders'
                            )
                            : null
                    )
                )
            );
        }

        if (activeView === 'returns') {
            content = React.createElement(
                'div',
                { className: 'magentopos-pos__layout magentopos-pos__layout--wide' },
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel' },
                    React.createElement('h2', null, 'Returns and Exchanges'),
                    React.createElement('p', { className: 'magentopos-pos__muted' }, 'Search for an order and select items to refund.'),
                    React.createElement('input', {
                        type: 'search',
                        placeholder: 'Search by order number, customer name, or email',
                        value: orderQuery,
                        onChange: function (event) {
                            setOrderQuery(event.target.value);
                        }
                    }),
                    orderResults.length
                        ? React.createElement(
                            'div',
                            { className: 'magentopos-pos__list' },
                            orderResults.map(function (order) {
                                return React.createElement(
                                    'button',
                                    {
                                        key: order.order_id,
                                        className: 'magentopos-pos__list-item',
                                        onClick: function () {
                                            selectOrder(order);
                                        }
                                    },
                                    React.createElement('strong', null, '#' + order.increment_id + ' - ' + formatMoney(order.grand_total, props.currency)),
                                    React.createElement('span', null, (order.customer || 'Guest') + ' · ' + order.created_at)
                                );
                            })
                        )
                        : React.createElement('div', { className: 'magentopos-pos__empty' }, 'No orders yet.')
                ),
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel' },
                    React.createElement('h2', null, 'Refund basket'),
                    selectedOrder
                        ? React.createElement(
                            'div',
                            { className: 'magentopos-pos__refund' },
                            React.createElement('div', { className: 'magentopos-pos__refund-meta' },
                                React.createElement('strong', null, '#' + selectedOrder.increment_id),
                                React.createElement('span', null, selectedOrder.customer_email || 'Guest')
                            ),
                            (selectedOrder.items || []).map(function (item) {
                                return React.createElement(
                                    'div',
                                    { className: 'magentopos-pos__refund-item', key: item.item_id },
                                    React.createElement('div', null, item.name),
                                    React.createElement('div', { className: 'magentopos-pos__refund-input' },
                                        React.createElement('input', {
                                            type: 'number',
                                            step: '0.01',
                                            min: 0,
                                            max: item.qty_refundable,
                                            value: refundQty[item.item_id] || 0,
                                            onChange: function (event) {
                                                updateRefundQty(item.item_id, event.target.value);
                                            }
                                        }),
                                        React.createElement('span', null, 'of ' + item.qty_refundable)
                                    )
                                );
                            }),
                            returnsMessage ? React.createElement('div', { className: 'magentopos-pos__success' }, returnsMessage) : null,
                            returnsError ? React.createElement('div', { className: 'magentopos-pos__error' }, returnsError) : null,
                            React.createElement(
                                'button',
                                {
                                    className: 'magentopos-pos__primary',
                                    disabled: returnsLoading,
                                    onClick: handleRefund
                                },
                                returnsLoading ? 'Refunding...' : 'Process Refund'
                            )
                        )
                        : React.createElement('div', { className: 'magentopos-pos__empty' }, 'Select an order to refund.')
                )
            );
        }

        if (activeView === 'reports') {
            var salesTotals = salesReport && salesReport.totals ? salesReport.totals : null;
            var profitTotals = profitReport && profitReport.totals ? profitReport.totals : null;
            var dailySales = salesReport && salesReport.daily ? salesReport.daily : [];
            var maxGross = 0;
            dailySales.forEach(function (day) {
                if (day.gross > maxGross) {
                    maxGross = day.gross;
                }
            });

            content = React.createElement(
                'div',
                { className: 'magentopos-pos__layout magentopos-pos__layout--wide' },
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel' },
                    React.createElement('h2', null, 'Sales report'),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__filters' },
                        React.createElement('input', {
                            type: 'date',
                            value: reportFrom,
                            onChange: function (event) {
                                setReportFrom(event.target.value);
                            }
                        }),
                        React.createElement('input', {
                            type: 'date',
                            value: reportTo,
                            onChange: function (event) {
                                setReportTo(event.target.value);
                            }
                        }),
                        React.createElement(
                            'button',
                            { className: 'magentopos-pos__ghost', onClick: function () { setQuickRange(7); } },
                            '7d'
                        ),
                        React.createElement(
                            'button',
                            { className: 'magentopos-pos__ghost', onClick: function () { setQuickRange(30); } },
                            '30d'
                        )
                    ),
                    salesTotals
                        ? React.createElement(
                            'div',
                            { className: 'magentopos-pos__stats' },
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Orders'),
                                React.createElement('strong', null, salesTotals.orders)
                            ),
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Gross'),
                                React.createElement('strong', null, formatMoney(salesTotals.gross, props.currency))
                            ),
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Net'),
                                React.createElement('strong', null, formatMoney(salesTotals.net, props.currency))
                            )
                        )
                        : React.createElement('div', { className: 'magentopos-pos__empty' }, 'Loading sales data...'),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__chart' },
                        dailySales.map(function (day) {
                            var width = maxGross ? Math.round((day.gross / maxGross) * 100) : 0;
                            return React.createElement(
                                'div',
                                { className: 'magentopos-pos__chart-row', key: day.day },
                                React.createElement('span', null, day.day),
                                React.createElement('div', { className: 'magentopos-pos__chart-bar' },
                                    React.createElement('div', { className: 'magentopos-pos__chart-fill', style: { width: width + '%' } })
                                ),
                                React.createElement('strong', null, formatMoney(day.gross, props.currency))
                            );
                        })
                    )
                ),
                React.createElement(
                    'section',
                    { className: 'magentopos-pos__panel' },
                    React.createElement('h2', null, 'Profit and Loss'),
                    profitTotals
                        ? React.createElement(
                            'div',
                            { className: 'magentopos-pos__stats' },
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Net sales'),
                                React.createElement('strong', null, formatMoney(profitTotals.net_sales, props.currency))
                            ),
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'COGS'),
                                React.createElement('strong', null, formatMoney(profitTotals.cogs, props.currency))
                            ),
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Gross profit'),
                                React.createElement('strong', null, formatMoney(profitTotals.gross_profit, props.currency))
                            ),
                            React.createElement('div', { className: 'magentopos-pos__stat' },
                                React.createElement('span', null, 'Margin'),
                                React.createElement('strong', null, profitTotals.margin.toFixed(2) + '%')
                            )
                        )
                        : React.createElement('div', { className: 'magentopos-pos__empty' }, 'Loading profit data...')
                )
            );
        }

        return React.createElement(
            'div',
            { className: 'magentopos-pos' },
            React.createElement(
                'header',
                { className: 'magentopos-pos__header' },
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__brand' },
                    React.createElement('span', { className: 'magentopos-pos__brand-mark' }, 'POS'),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__brand-copy' },
                        React.createElement('div', { className: 'magentopos-pos__store' }, props.storeName),
                        React.createElement('div', { className: 'magentopos-pos__tagline' }, 'Fast lane checkout')
                    )
                ),
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__nav' },
                    React.createElement(
                        'button',
                        {
                            className: activeView === 'sell' ? 'is-active' : '',
                            onClick: function () { setActiveView('sell'); }
                        },
                        'Sell'
                    ),
                    React.createElement(
                        'button',
                        {
                            className: activeView === 'returns' ? 'is-active' : '',
                            onClick: function () { setActiveView('returns'); }
                        },
                        'Returns'
                    ),
                    React.createElement(
                        'button',
                        {
                            className: activeView === 'reports' ? 'is-active' : '',
                            onClick: function () { setActiveView('reports'); }
                        },
                        'Reports'
                    )
                ),
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__status' },
                    React.createElement(
                        'div',
                        { className: isOnline ? 'magentopos-pos__pill is-online' : 'magentopos-pos__pill is-offline' },
                        isOnline ? 'Online' : 'Offline'
                    ),
                    React.createElement(
                        'div',
                        { className: 'magentopos-pos__meta' },
                        React.createElement('div', null, totals.count + ' items'),
                        React.createElement('div', null, formatMoney(totals.subtotal, props.currency))
                    )
                ),
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__clock' },
                    lastUpdated ? 'Updated ' + lastUpdated.toLocaleTimeString() : 'Syncing...'
                ),
                React.createElement(
                    'div',
                    { className: 'magentopos-pos__user' },
                    React.createElement('span', null, currentUser && currentUser.name ? currentUser.name : 'Admin'),
                    React.createElement(
                        'button',
                        { className: 'magentopos-pos__ghost', onClick: handleLogout },
                        'Sign out'
                    )
                )
            ),
            content
        );
    }

    function init(containerId) {
        var container = document.getElementById(containerId);
        if (!container) {
            return;
        }
        var apiBase = (container.getAttribute('data-api-base') || '').replace(/\/+$/, '');
        var props = {
            productsUrl: container.getAttribute('data-products-url') || (apiBase ? apiBase + '/products' : ''),
            loginUrl: container.getAttribute('data-login-url') || (apiBase ? apiBase + '/login' : ''),
            apiBase: apiBase,
            storeName: container.getAttribute('data-store-name') || 'Point of Sale',
            currency: container.getAttribute('data-currency') || 'USD'
        };

        if (ReactDOM.createRoot) {
            var root = ReactDOM.createRoot(container);
            root.render(React.createElement(App, props));
        } else {
            ReactDOM.render(React.createElement(App, props), container);
        }
    }

    return {
        init: init
    };
});
