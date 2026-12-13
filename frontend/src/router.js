import { createRouter, createWebHistory } from 'vue-router'
import { useAuth, homeFor } from '@/stores/auth'

const PublicLayout = () => import('@/layouts/PublicLayout.vue')
const AppLayout = () => import('@/layouts/AppLayout.vue')

const pages = import.meta.glob("./views/**/*.vue")
const v = (p) => pages[`./views/${p}.vue`]

const routes = [
  {
    path: '/',
    component: PublicLayout,
    children: [
      { path: '', name: 'home', component: v('public/Home') },
      { path: 'kurslar', name: 'catalog', component: v('public/Catalog'), meta: { title: 'Kurslar' } },
      { path: 'kurslar/:id', name: 'course', component: v('public/CourseDetail'), props: true },
      { path: 'kurslar/:id/sinov-dars/:lessonId', name: 'lesson-preview', component: v('public/LessonPreview'), props: true, meta: { title: 'Bepul dars' } },
    ],
  },
  { path: '/kirish', name: 'login', component: v('public/Login'), meta: { guest: true, title: 'Kirish' } },
  { path: '/royxatdan-otish', name: 'register', component: v('public/Register'), meta: { guest: true, title: 'Ro‘yxatdan o‘tish' } },
  { path: '/oqituvchi-bolish', name: 'teacher-apply', component: v('public/TeacherApply'), meta: { guest: true, title: 'O‘qituvchi bo‘lish' } },
  {
    path: '/talaba',
    component: AppLayout,
    meta: { roles: ['student'] },
    children: [
      { path: '', name: 's-dashboard', component: v('student/Dashboard'), meta: { title: 'Bosh sahifa' } },
      { path: 'kurs/:id', name: 's-course', component: v('student/Course'), props: true, meta: { title: 'Kurs' } },
      { path: 'dars/:id', name: 's-lesson', component: v('student/Lesson'), props: true, meta: { title: 'Dars' } },
      { path: 'testlar', name: 's-tests', component: v('student/Tests'), meta: { title: 'Testlar' } },
      { path: 'test/:id', name: 's-test', component: v('student/TestTake'), props: true, meta: { title: 'Test', focus: true } },
      { path: 'vazifalar', name: 's-assignments', component: v('student/Assignments'), meta: { title: 'Vazifalar' } },
      { path: 'jonli-darslar', name: 's-live', component: v('student/Live'), meta: { title: 'Jonli darslar' } },
      { path: 'yangiliklar', name: 's-news', component: v('student/News'), meta: { title: 'Yangiliklar' } },
      { path: 'reyting', name: 's-rating', component: v('student/Rating'), meta: { title: 'Reyting' } },
      { path: 'bellashuvlar', name: 's-duels', component: v('student/Duels'), meta: { title: 'Bellashuvlar' } },
      { path: 'tolov/:id', name: 's-payment', component: v('student/PaymentResult'), props: true, meta: { title: 'To‘lov holati' } },
    ],
  },
  {
    path: '/oqituvchi',
    component: AppLayout,
    // Administratorlar ham barcha kurslar kontentini shu bo'lim orqali tahrirlaydi.
    meta: { roles: ['teacher', 'admin', 'super_admin'] },
    children: [
      { path: '', name: 't-dashboard', component: v('teacher/Dashboard'), meta: { title: 'Bosh sahifa' } },
      { path: 'kurslar', name: 't-courses', component: v('teacher/Courses'), meta: { title: 'Kurslarim' } },
      { path: 'kurslar/:id', name: 't-course', component: v('teacher/CourseManage'), props: true, meta: { title: 'Kursni boshqarish' } },
      { path: 'testlar', name: 't-tests', component: v('teacher/Tests'), meta: { title: 'Testlar' } },
      { path: 'testlar/:id', name: 't-test', component: v('teacher/TestEditor'), props: true, meta: { title: 'Test muharriri' } },
      { path: 'vazifalar', name: 't-assignments', component: v('teacher/Assignments'), meta: { title: 'Vazifalar' } },
      { path: 'vazifalar/:id', name: 't-submissions', component: v('teacher/Submissions'), props: true, meta: { title: 'Javoblar' } },
      { path: 'talabalar', name: 't-students', component: v('teacher/Students'), meta: { title: 'Talabalar' } },
      { path: 'natijalar', name: 't-results', component: v('teacher/Results'), meta: { title: 'Test natijalari' } },
      { path: 'jonli-darslar', name: 't-live', component: v('teacher/Live'), meta: { title: 'Jonli darslar' } },
      { path: 'yangiliklar', name: 't-news', component: v('teacher/News'), meta: { title: 'Yangiliklar' } },
    ],
  },
  {
    path: '/admin',
    component: AppLayout,
    meta: { roles: ['admin', 'super_admin'] },
    children: [
      { path: '', name: 'a-dashboard', component: v('admin/Dashboard'), meta: { title: 'Boshqaruv paneli' } },
      { path: 'foydalanuvchilar', name: 'a-users', component: v('admin/Users'), meta: { title: 'Foydalanuvchilar' } },
      { path: 'kurslar', name: 'a-courses', component: v('admin/Courses'), meta: { title: 'Kurslar' } },
      { path: 'yozilishlar', name: 'a-enrollments', component: v('admin/Enrollments'), meta: { title: 'Kursga yozilishlar' } },
      { path: 'arizalar', name: 'a-applications', component: v('admin/Applications'), meta: { title: 'O‘qituvchi arizalari' } },
      { path: 'tolovlar', name: 'a-payments', component: v('admin/Payments'), meta: { title: 'To‘lovlar' } },
      { path: 'fanlar', name: 'a-subjects', component: v('admin/Subjects'), meta: { title: 'Universitet fanlari' } },
    ],
  },
  {
    path: '/profil',
    component: AppLayout,
    meta: { roles: ['student', 'teacher', 'admin', 'super_admin'] },
    children: [{ path: '', name: 'profile', component: v('Profile'), meta: { title: 'Profil' } }],
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: v('NotFound') },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to, from, saved) => saved || (to.hash ? { el: to.hash } : { top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuth()
  if (!auth.loaded) await auth.fetch()

  const roles = to.matched.find((r) => r.meta.roles)?.meta.roles
  if (roles) {
    if (!auth.user) return { name: 'login', query: { next: to.fullPath } }
    if (!roles.includes(auth.user.rol)) return homeFor(auth.user.rol)
  }
  if (to.meta.guest && auth.user) return homeFor(auth.user.rol)
})

router.afterEach((to) => {
  document.title = (to.meta.title ? to.meta.title + ' · ' : '') + 'EduTalim'
})

export default router
