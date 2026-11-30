@madcoders_rma @madcoders_rma_auth_signed_in
Feature: Returning an order within a seasonal return deadline as a signed in customer
    In order to return holiday purchases after the normal return window
    As a signed in customer
    I want the reasons extended by a seasonal rule to be offered for orders placed in that season

    Background:
        Given the store operates on a single channel in "United States"
        And the store ships everywhere for "Standard shipping"
        And the store allows paying Offline for all channels
        And the store has a product "Product A"
        And the store has customer "John Doe" with email "john.doe@madcoders.pl"
        And I registered with previously used "john.doe@madcoders.pl" email and "MyPassword.123" password
        And I am logged in as "john.doe@madcoders.pl"
        And there is a customer "john.doe@madcoders.pl" that placed order with "Product A" product to "United States" based billing address with "Standard shipping" shipping method and "Offline" payment method
        And this order has already been shipped
        And the order's state is "fulfilled"
        And there are return reasons:
            | code      | name      | deadline_to_return |
            | reason_14 | Reason 14 | 14                 |
            | reason_7  | Reason 7  | 7                  |
        And the order was placed 32 days ago
        And the order was shipped 30 days ago

    @ui
    Scenario: The order cannot be returned once every reason has expired
        When I browse my orders
        Then I should not see the return button for latest order

    @ui
    Scenario: An "until date" rule reopens only the extended reason
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" until 5 days from now
        When I browse my orders
        Then I should see the return button for latest order
        When I click return button at latest order
        Then I should be redirected to order return page for latest order
        And the return reason "reason_14" should be available
        And the return reason "reason_7" should not be available

    @ui
    Scenario: A "days" rule reopens the reason while the total days since shipment are not exceeded
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" 45 days
        When I browse my orders
        Then I should see the return button for latest order

    @ui
    Scenario: A "days" rule that is already used up does not reopen the reason
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" 25 days
        When I browse my orders
        Then I should not see the return button for latest order

    @ui
    Scenario: A rule does not apply to an order placed outside its window
        Given there is a seasonal return deadline "Christmas" for orders placed between 60 and 40 days ago giving the return reason "reason_14" until 5 days from now
        When I browse my orders
        Then I should not see the return button for latest order

    @ui
    Scenario: The reason is no longer offered after the seasonal date has passed
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" until 2 days ago
        When I browse my orders
        Then I should not see the return button for latest order

    @ui
    Scenario: A disabled rule does not reopen the reason
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" until 5 days from now
        And the seasonal return deadline "Christmas" has been disabled
        When I browse my orders
        Then I should not see the return button for latest order

    @ui
    Scenario: A grace period extends the seasonal date
        Given there is a seasonal return deadline "Christmas" for orders placed between 40 and 20 days ago giving the return reason "reason_14" until 2 days ago
        And the return reason "reason_14" has a grace period of 5 days for the order
        When I browse my orders
        Then I should see the return button for latest order
