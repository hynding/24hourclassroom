import { newSpecPage } from '@stencil/core/testing';
import { ApiError } from '@24hc/api-client';

const finishProviderSignIn = jest.fn();
const navigate = jest.fn();
jest.mock('../../services/auth-store', () => ({ authStore: { finishProviderSignIn: (...a: unknown[]) => finishProviderSignIn(...a) } }));
jest.mock('../../services/navigate', () => ({ navigate: (...a: unknown[]) => navigate(...a) }));

import { PageOauthReturn } from './page-oauth-return';

const land = async (search: string) => {
  const page = await newSpecPage({
    components: [PageOauthReturn],
    html: '<page-oauth-return></page-oauth-return>',
    url: `http://localhost/auth/google/return${search}`,
  });
  await page.waitForChanges();
  return page;
};

describe('page-oauth-return', () => {
  beforeEach(() => {
    finishProviderSignIn.mockReset();
    navigate.mockReset();
  });

  it('signs in with the token and goes home', async () => {
    finishProviderSignIn.mockResolvedValue('signed-in');
    await land('?access_token=abc');
    expect(finishProviderSignIn).toHaveBeenCalledWith('google', 'abc');
    expect(navigate).toHaveBeenCalledWith('/');
  });

  it('sends a new address on to choose its role', async () => {
    finishProviderSignIn.mockResolvedValue('finish-sign-up');
    await land('?access_token=abc');
    expect(navigate).toHaveBeenCalledWith('/register/role');
  });

  it('explains a blocked account and any other failure on the sign-in page', async () => {
    finishProviderSignIn.mockRejectedValue(new ApiError(400, 'Your account has been blocked by an administrator'));
    await land('?access_token=abc');
    expect(navigate).toHaveBeenCalledWith('/login?error=deactivated');

    navigate.mockReset();
    await land('?error=Grant%20failed');
    expect(finishProviderSignIn).toHaveBeenCalledTimes(1);
    expect(navigate).toHaveBeenCalledWith('/login?error=oauth');
  });
});
