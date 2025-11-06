const emailRouteComponent = () => import('@/pages/apps/email/index.vue')

// Project routes
const projectListComponent = () => import('@/project/pages/ProjectListIndex.vue')
const projectViewComponent = () => import('@/project/pages/ProjectViewPage.vue')
const projectEditComponent = () => import('@/project/pages/ProjectEditIndex.vue')
const apartmentEditComponent = () => import('@/construction/pages/ApartmentEditPage.vue')
const roleManagementComponent = () => import('@/roles/pages/RoleManagement.vue')

// OneC connections components
const onecConnectionsListComponent = () => import('@/onec-connections/list/index.vue')
const onecConnectionsAddComponent = () => import('@/onec-connections/add/index.vue')  
const onecConnectionsEditComponent = () => import('@/onec-connections/edit/[id].vue')
const onecConnectionsPreviewComponent = () => import('@/onec-connections/preview/[id].vue')

// Sales offices components
const salesOfficesListComponent = () => import('@/sales-offices/list/index.vue')
const salesOfficesAddComponent = () => import('@/sales-offices/add/index.vue')
const salesOfficesEditComponent = () => import('@/sales-offices/edit/[id].vue')
const salesOfficesPreviewComponent = () => import('@/sales-offices/preview/[id].vue')

// Financial components
const paymentPlansListComponent = () => import('@/financial/pages/PaymentPlansPage.vue')
const paymentPlanDetailComponent = () => import('@/financial/pages/PaymentPlanDetailPage.vue')

// News components
const newsListComponent = () => import('@/news/pages/NewsListPage.vue')
const newsFormComponent = () => import('@/news/pages/NewsFormPage.vue')

// Leads components
const leadsListComponent = () => import('@/leads/pages/LeadsListPage.vue')
const leadFormComponent = () => import('@/leads/pages/LeadFormPage.vue')

// 👉 Redirects
export const redirects = [
  // ℹ️ We are redirecting to different pages based on role.
  // NOTE: Role is just for UI purposes. ACL is based on abilities.
  {
    path: '/',
    name: 'index',
    redirect: to => {
      // TODO: Get type from backend
      const userData = useCookie('userData')
      const userRole = userData.value?.role
      
      // Админы - на CRM дашборд
      if (userRole === 'admin')
        return { name: 'dashboards-crm' }
      
      // Директора - на аналитику
      if (userRole === 'director')
        return { name: 'dashboards-analytics' }
      
      // Менеджеры по продажам - на CRM
      if (userRole === 'sales_manager')
        return { name: 'dashboards-crm' }
      
      // Клиенты - на контроль доступа
      if (userRole === 'client')
        return { name: 'access-control' }
      
      return { name: 'login', query: to.query }
    },
  },
  {
    path: '/pages/user-profile',
    name: 'pages-user-profile',
    redirect: () => ({ name: 'pages-user-profile-tab', params: { tab: 'profile' } }),
  },
  {
    path: '/pages/account-settings',
    name: 'pages-account-settings',
    redirect: () => ({ name: 'pages-account-settings-tab', params: { tab: 'account' } }),
  },
]
export const routes = [
  // Email filter
  {
    path: '/apps/email/filter/:filter',
    name: 'apps-email-filter',
    component: emailRouteComponent,
    meta: {
      navActiveLink: 'apps-email',
      layoutWrapperClasses: 'layout-content-height-fixed',
    },
  },

  // Email label
  {
    path: '/apps/email/label/:label',
    name: 'apps-email-label',
    component: emailRouteComponent,
    meta: {
      // contentClass: 'email-application',
      navActiveLink: 'apps-email',
      layoutWrapperClasses: 'layout-content-height-fixed',
    },
  },
  {
    path: '/dashboards/logistics',
    name: 'dashboards-logistics',
    component: () => import('@/pages/apps/logistics/dashboard.vue'),
  },
  {
    path: '/dashboards/academy',
    name: 'dashboards-academy',
    component: () => import('@/pages/apps/academy/dashboard.vue'),
  },
  {
    path: '/apps/ecommerce/dashboard',
    name: 'apps-ecommerce-dashboard',
    component: () => import('@/pages/dashboards/ecommerce.vue'),
  },

  // Project routes
  {
    path: '/projects',
    name: 'apps-projects',
    component: projectListComponent,
    meta: {
      action: 'view',
      subject: 'Projects',
    },
  },
  {
    path: '/project/view/:id',
    name: 'project-view-id',
    component: projectViewComponent,
    meta: {
      action: 'view', 
      subject: 'Projects',
    },
  },
  {
    path: '/project/edit/:id',
    name: 'project-edit-id',
    component: projectEditComponent,
    meta: {
      action: 'edit',
      subject: 'Projects',
    },
  },
  {
    path: '/project/:projectId/apartment/:propertyId/edit',
    name: 'apartment-edit',
    component: apartmentEditComponent,
    meta: {
      action: 'edit',
      subject: 'Projects',
    },
  },

  // Role management routes
  {
    path: '/roles',
    name: 'roles-management',
    component: roleManagementComponent,
    meta: {
      action: 'view',
      subject: 'Roles',
    },
  },

  // OneC connections routes
  {
    path: '/onec-connections',
    name: 'onec-connections-list',
    component: onecConnectionsListComponent,
    meta: {
      action: 'view',
      subject: 'Onec_connections',
    },
  },
  {
    path: '/onec-connections/add',
    name: 'onec-connections-add',
    component: onecConnectionsAddComponent,
    meta: {
      action: 'create',
      subject: 'Onec_connections',
    },
  },
  {
    path: '/onec-connections/edit/:id',
    name: 'onec-connections-edit-id',
    component: onecConnectionsEditComponent,
    meta: {
      action: 'edit',
      subject: 'Onec_connections',
    },
  },
  {
    path: '/onec-connections/preview/:id',
    name: 'onec-connections-preview-id',
    component: onecConnectionsPreviewComponent,
    meta: {
      action: 'view',
      subject: 'Onec_connections',
    },
  },

  // Sales offices routes
  {
    path: '/sales-offices',
    name: 'sales-offices-list',
    component: salesOfficesListComponent,
    meta: {
      action: 'view',
      subject: 'Sales_offices',
    },
  },
  {
    path: '/sales-offices/add',
    name: 'sales-offices-add',
    component: salesOfficesAddComponent,
    meta: {
      action: 'create',
      subject: 'Sales_offices',
    },
  },
  {
    path: '/sales-offices/edit/:id',
    name: 'sales-offices-edit-id',
    component: salesOfficesEditComponent,
    meta: {
      action: 'edit',
      subject: 'Sales_offices',
    },
  },
  {
    path: '/sales-offices/preview/:id',
    name: 'sales-offices-preview-id',
    component: salesOfficesPreviewComponent,
    meta: {
      action: 'view',
      subject: 'Sales_offices',
    },
  },

  // Installment sales routes
  {
    path: '/payment-plans',
    name: 'payment-plans-list',
    component: paymentPlansListComponent,
    meta: {
      requiresAuth: true,
      action: 'view',
      subject: 'Sales',
    },
  },
  {
    path: '/payment-plans/:id',
    name: 'payment-plan-detail',
    component: paymentPlanDetailComponent,
    meta: {
      requiresAuth: true,
      action: 'view',
      subject: 'Sales',
    },
  },

  // News routes
  {
    path: '/news',
    name: 'news-list',
    component: newsListComponent,
    meta: {
      requiresAuth: true,
      action: 'view',
      subject: 'News',
    },
  },
  {
    path: '/news/create',
    name: 'news-create',
    component: newsFormComponent,
    meta: {
      requiresAuth: true,
      action: 'create',
      subject: 'News',
    },
  },
  {
    path: '/news/:id/edit',
    name: 'news-edit',
    component: newsFormComponent,
    meta: {
      requiresAuth: true,
      action: 'edit',
      subject: 'News',
    },
  },

  // Leads routes
  {
    path: '/leads',
    name: 'leads-list',
    component: leadsListComponent,
    meta: {
      requiresAuth: true,
      action: 'view',
      subject: 'Leads',
    },
  },
  {
    path: '/leads/create',
    name: 'leads-create',
    component: leadFormComponent,
    meta: {
      requiresAuth: true,
      action: 'create',
      subject: 'Leads',
    },
  },
  {
    path: '/leads/:id/edit',
    name: 'leads-edit',
    component: leadFormComponent,
    meta: {
      requiresAuth: true,
      action: 'edit',
      subject: 'Leads',
    },
  },

  // Change password route
  {
    path: '/change-password',
    name: 'change-password',
    component: () => import('@/pages/change-password.vue'),
    meta: {
      requiresAuth: true,
    },
  },
]
