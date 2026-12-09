<?php

namespace Drupal\Tests\profile\Functional;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Test\AssertMailTrait;
use Drupal\user\Entity\Role;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests attaching of profile entity forms to other forms.
 *
 * @group profile
 */
#[RunTestsInSeparateProcesses]
#[Group('profile')]
class ProfileRegisterFormTest extends ProfileTestBase {

  use AssertMailTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'token',
    'profile_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Set welcome emails message to contain profile token.
    $config = $this->container->get('config.factory')->getEditable('user.mail');
    $body = $config->get('register_no_approval_required.body');
    $body = str_replace(
      '[user:display-name]',
      sprintf('[user:%s:%s:value]', $this->type->id(), $this->field->getName()),
      $body
    );
    $config->set('register_no_approval_required.body', $body)->save();
  }

  /**
   * Test user registration integration.
   */
  public function testUserRegisterForm() {
    $id = $this->type->id();
    $field_name = $this->field->getName();

    $this->field->setRequired(TRUE);
    $this->field->save();

    // Allow registration without administrative approval and log in user
    // directly after registering.
    \Drupal::configFactory()->getEditable('user.settings')
      ->set('register', UserInterface::REGISTER_VISITORS)
      ->set('verify_mail', 0)
      ->save();
    Role::load(AccountInterface::AUTHENTICATED_ROLE)
      ->grantPermission('view own test profile')
      ->save();

    $this->drupalGet('user/register');
    // Verify that the additional profile field is attached and required.
    $name = $this->randomMachineName();
    $pass_raw = $this->randomMachineName();
    // Use existing email to verify normal validation happens.
    $edit = [
      'name' => $name,
      'mail' => $this->adminUser->getEmail(),
      'pass[pass1]' => $pass_raw,
      'pass[pass2]' => $pass_raw,
    ];
    $this->submitForm($edit, 'Create new account');

    $this->assertSession()->pageTextContains(new FormattableMarkup('@name field is required.', ['@name' => $this->field->getLabel()]));
    $this->assertSession()->pageTextContains(new FormattableMarkup('The email address @email is already taken.', ['@email' => $this->adminUser->getEmail()]));

    // Verify that we can register.
    $edit['mail'] = $this->randomMachineName() . '@example.com';
    $full_name = 'John Doe';
    $edit[$id . "_profiles[0][entity][$field_name][0][value]"] = $full_name;
    $this->submitForm($edit, 'Create new account');
    $this->assertSession()->pageTextContains(new FormattableMarkup('Registration successful. You are now logged in.', []));

    // Confirm that registration emails is sent and contains data from profile.
    $mails = $this->getMails(['key' => 'register_no_approval_required']);
    $this->assertEquals(1, count($mails));
    $this->assertMailString('body', $full_name, 1);

    $users = $this->container->get('entity_type.manager')->getStorage('user')->loadByProperties(['name' => $name]);
    $new_user = reset($users);
    // Verify hook_profile_insert() saw the new account as the owner.
    \Drupal::state()->resetCache();
    $this->assertSame([(int) $new_user->id()], \Drupal::state()->get('profile_test.insert_owners'));
    $this->assertTrue($new_user->isActive(), 'New account is active after registration.');

    /** @var \Drupal\profile\ProfileStorageInterface $storage */
    $storage = $this->container->get('entity_type.manager')->getStorage('profile');

    // Verify that a new profile was created for the new user ID.
    $profile = $storage->loadByUser($new_user, $this->type->id());

    $this->assertEquals($profile->get($field_name)->value, $edit[$id . "_profiles[0][entity][$field_name][0][value]"], 'Field value found in loaded profile.');
    // Verify that, as the first profile of this type for the user, it was set
    // as default.
    $this->assertTrue($profile->isDefault());

    // Verify that the profile field value appears on the user account page.
    $this->drupalGet($profile->toUrl());
    $this->assertSession()->pageTextContains($edit[$id . "_profiles[0][entity][$field_name][0][value]"]);
  }

}
