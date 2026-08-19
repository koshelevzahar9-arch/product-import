import { expect, test } from '@playwright/test';

test.describe('catalog', () => {
  test('login, list, card and import pages', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByText('Вход')).toBeVisible();
    await page.getByLabel('Email').fill('admin@local.test');
    await page.getByLabel('Пароль').fill('admin123');

    const login = page.waitForResponse(
      (res) => res.url().includes('/api/auth/login') && res.request().method() === 'POST',
    );
    await page.getByRole('button', { name: 'Войти' }).click();
    expect((await login).ok()).toBeTruthy();
    await expect(page).toHaveURL(/\/products/);
    await expect(page.getByText('Список товаров')).toBeVisible();

    await page.getByLabel('Название').fill('Fixture');
    await page.getByRole('button', { name: 'Найти' }).click();
    await page.getByRole('link', { name: 'Fixture tights' }).click();
    await expect(page).toHaveURL(/\/products\/\d+/);
    await expect(page.getByText('Fixture tights')).toBeVisible();
    await expect(page.getByText('Цвет')).toBeVisible();
    await expect(page.getByText('Nero')).toBeVisible();

    await page.getByRole('link', { name: 'Импорт' }).click();
    await expect(page.getByText('Импорт товаров')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Загрузить в очередь' })).toBeVisible();
  });
});
